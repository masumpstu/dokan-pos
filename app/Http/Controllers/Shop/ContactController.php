<?php

namespace App\Http\Controllers\Shop;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\DueEntry;
use App\Services\DueService;
use App\Services\Sms\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $type = in_array($request->type, array_keys(Contact::TYPES)) ? $request->type : 'customer';
        $q = Contact::where('type', $type);
        if ($s = trim((string) $request->q)) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%".toEn($s)."%"));
        }
        if ($request->due === 'receivable') {
            $q->where('balance', '>', 0);
        } elseif ($request->due === 'payable') {
            $q->where('balance', '<', 0);
        }
        $q->orderBy($request->sort === 'balance' ? 'balance' : 'name', $request->sort === 'balance' ? 'desc' : 'asc');
        if ($request->export) {
            $rows = $q->get()->map(fn ($c) => [$c->name, $c->phone, $c->address, (float) $c->balance])->all();

            return Excel::download(new ArrayExport($rows, [__('নাম'), __('মোবাইল'), __('ঠিকানা'), __('ব্যালান্স')], 'Contacts'), "contacts-$type.xlsx");
        }
        $contacts = $q->paginate(25)->withQueryString();
        $counts = Contact::selectRaw('type, count(*) c')->groupBy('type')->pluck('c', 'type');

        return view('contacts.index', compact('contacts', 'type', 'counts'));
    }

    public function create(Request $request)
    {
        return view('contacts.form', ['contact' => new Contact(['type' => $request->input('type', 'customer')])]);
    }

    public function edit(Contact $contact)
    {
        return view('contacts.form', compact('contact'));
    }

    protected function validated(Request $request): array
    {
        $request->merge(['phone' => $request->phone ? SmsService::normalize($request->phone) : null,
            'opening_balance' => toEn($request->opening_balance), 'salary' => toEn($request->salary)]);

        return $request->validate([
            'type' => ['required', Rule::in(array_keys(Contact::TYPES))],
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:100',
            'salary' => 'nullable|numeric|min:0',
            'opening_balance' => 'nullable|numeric',
            'opening_side' => 'nullable|in:receivable,payable',
            'note' => 'nullable|string|max:1000',
            'photo' => 'nullable|image|max:2048',
        ]);
    }

    public function store(Request $request, DueService $due)
    {
        $data = $this->validated($request);
        $contact = DB::transaction(function () use ($request, $data, $due) {
            $opening = abs((float) ($data['opening_balance'] ?? 0)) * (($data['opening_side'] ?? ($data['type'] === 'supplier' ? 'payable' : 'receivable')) === 'payable' ? -1 : 1);
            $attrs = collect($data)->except(['photo', 'opening_side', 'opening_balance'])->all();
            $attrs['salary'] = $data['salary'] ?? 0;
            $attrs['opening_balance'] = $opening;
            if ($request->hasFile('photo')) {
                $attrs['photo'] = store_upload($request->file('photo'), 'contacts');
            }
            $c = Contact::create($attrs);
            $due->record($c, 'opening', $opening, $c, __('শুরুর বাকি'));

            return $c;
        });
        if ($request->expectsJson()) {
            return response()->json($contact);
        }

        return redirect()->route('contacts.index', ['type' => $contact->type])->with('success', __('কন্টাক্ট যোগ হয়েছে।'));
    }

    public function update(Request $request, Contact $contact)
    {
        $data = $this->validated($request);
        $attrs = collect($data)->except(['photo', 'opening_side', 'opening_balance', 'type'])->all();
        $attrs['salary'] = $data['salary'] ?? 0;
        if ($request->hasFile('photo')) {
            $attrs['photo'] = store_upload($request->file('photo'), 'contacts');
        }
        $contact->update($attrs);

        return redirect()->route('contacts.show', $contact)->with('success', __('আপডেট হয়েছে।'));
    }

    public function show(Request $request, Contact $contact)
    {
        $from = $request->date('from');
        $to = $request->date('to');
        $entries = DueEntry::where('contact_id', $contact->id)
            ->when($from, fn ($q) => $q->whereDate('entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('entry_date', '<=', $to))
            ->orderByDesc('entry_date')->orderByDesc('id')->paginate(30)->withQueryString();
        $invoices = class_exists(\App\Models\Invoice::class) ? $contact->invoices()->latest('invoice_date')->limit(20)->get() : collect();
        $stats = class_exists(\App\Models\Invoice::class) ? $contact->invoices()->selectRaw('type, count(*) c, sum(total) t, sum(paid) p')->groupBy('type')->get()->keyBy('type') : collect();
        $salaries = $contact->type === 'employee' && class_exists(\App\Models\Expense::class) ? \App\Models\Expense::where('contact_id', $contact->id)->latest('expense_date')->limit(24)->get() : collect();

        return view('contacts.show', compact('contact', 'entries', 'invoices', 'stats', 'salaries'));
    }

    public function destroy(Contact $contact)
    {
        $contact->delete();

        return redirect()->route('contacts.index', ['type' => $contact->type])->with('success', __('কন্টাক্ট রিসাইকেল বিনে পাঠানো হয়েছে।'));
    }

    /** JSON search for POS customer picker */
    public function search(Request $request)
    {
        $type = $request->input('type', 'customer');
        $s = trim((string) $request->q);

        return Contact::where('type', $type)->when($s, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', '%'.toEn($s).'%')))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'phone', 'balance', 'address']);
    }
}
