<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\DueEntry;
use App\Services\CashService;
use App\Services\DueService;
use App\Services\PdfService;
use App\Services\Sms\SmsService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** বাকির খাতা — receivables/payables per contact, Gave/Received entries, SMS reminders, statements. */
class DueBookController extends Controller
{
    public function index(Request $request)
    {
        $totals = Contact::selectRaw('sum(case when balance > 0 then balance else 0 end) rec, sum(case when balance < 0 then -balance else 0 end) pay, sum(case when balance > 0 then 1 else 0 end) rc, sum(case when balance < 0 then 1 else 0 end) pc')->first();
        $tab = in_array($request->tab, ['receivable', 'payable', 'all', 'history']) ? $request->tab : 'receivable';
        if ($tab === 'history') {
            $from = $request->date('from');
            $to = $request->date('to');
            $entries = DueEntry::with('contact')->when($from, fn ($q) => $q->whereDate('entry_date', '>=', $from))->when($to, fn ($q) => $q->whereDate('entry_date', '<=', $to))
                ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))->latest('entry_date')->latest('id')->paginate(30)->withQueryString();

            return view('duebook.index', compact('totals', 'tab', 'entries'));
        }
        $q = Contact::query()->when($tab === 'receivable', fn ($q) => $q->where('balance', '>', 0))->when($tab === 'payable', fn ($q) => $q->where('balance', '<', 0))
            ->when($tab === 'all', fn ($q) => $q->where('balance', '!=', 0));
        if ($s = trim((string) $request->q)) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', '%'.toEn($s).'%'));
        }
        $contacts = $q->orderByRaw('abs(balance) desc')->paginate(25)->withQueryString();

        return view('duebook.index', compact('totals', 'tab', 'contacts'));
    }

    public function contact(Contact $contact)
    {
        return view('duebook.entry', ['contact' => $contact, 'action' => request('action', 'received')]);
    }

    /** New due / Gave (দিয়েছি) / Received (পেয়েছি) */
    public function entry(Request $request, DueService $due, CashService $cash)
    {
        $request->merge(['amount' => toEn($request->amount)]);
        $data = $request->validate([
            'contact_id' => 'nullable|integer', 'name' => 'required_without:contact_id|nullable|string|max:150', 'phone' => 'nullable|string|max:20',
            'contact_type' => 'nullable|in:customer,supplier,employee',
            'action' => 'required|in:received,gave,new_receivable,new_payable', 'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'nullable|in:cash,bkash,nagad,rocket,card,bank', 'note' => 'nullable|string|max:255', 'entry_date' => 'nullable|date',
            'sms' => 'nullable|boolean',
        ]);
        $contact = DB::transaction(function () use ($data, $due, $cash) {
            $contact = ! empty($data['contact_id']) ? Contact::findOrFail($data['contact_id'])
                : Contact::create(['type' => $data['contact_type'] ?? 'customer', 'name' => $data['name'], 'phone' => $data['phone'] ? SmsService::normalize($data['phone']) : null]);
            $amt = (float) $data['amount'];
            $date = ! empty($data['entry_date']) ? \Carbon\Carbon::parse($data['entry_date']) : now();
            $method = $data['payment_method'] ?? 'cash';
            switch ($data['action']) {
                case 'received': // they paid us: receivable goes down, cash in
                    $e = $due->record($contact, 'received', -$amt, null, $data['note'] ?? null, $method, $date);
                    $cash->record('in', $amt, 'due_received', $e, __('বাকি আদায়').' — '.$contact->name, $method, $date, $contact->id);
                    break;
                case 'gave': // we paid them (or lent): payable goes down / receivable up, cash out
                    $e = $due->record($contact, 'gave', $amt, null, $data['note'] ?? null, $method, $date);
                    $cash->record('out', $amt, 'due_paid', $e, __('বাকি পরিশোধ').' — '.$contact->name, $method, $date, $contact->id);
                    break;
                case 'new_receivable': // e.g. product given on credit without invoice
                    $due->record($contact, 'new_due', $amt, null, $data['note'] ?? __('নতুন বাকি'), null, $date);
                    break;
                case 'new_payable':
                    $due->record($contact, 'new_due', -$amt, null, $data['note'] ?? __('নতুন বাকি'), null, $date);
                    break;
            }

            return $contact->fresh();
        });
        if (! empty($data['sms']) && $contact->phone) {
            $msg = __(':shop: :amount :what। বর্তমান :label: :balance। ধন্যবাদ।', ['shop' => Tenant::shop()->name, 'amount' => taka($data['amount']),
                'what' => in_array($data['action'], ['received']) ? __('জমা পেয়েছি') : ($data['action'] === 'gave' ? __('প্রদান করা হয়েছে') : __('বাকি যোগ হয়েছে')),
                'label' => $contact->balance >= 0 ? __('বাকি') : __('পাওনা'), 'balance' => taka(abs($contact->balance))]);
            app(SmsService::class)->send($contact->phone, $msg, 'due_reminder', Tenant::shop());
        }

        return redirect()->route('contacts.show', $contact)->with('success', __('এন্ট্রি সেভ হয়েছে।'));
    }

    public function deleteEntry(DueEntry $entry, DueService $due, CashService $cash)
    {
        abort_unless(in_array($entry->type, ['received', 'gave', 'new_due']), 403, __('ইনভয়েসের এন্ট্রি ইনভয়েস থেকে বদলান।'));
        DB::transaction(function () use ($entry, $due, $cash) {
            $cash->removeFor($entry);
            $c = $entry->contact;
            $entry->delete();
            $due->recalculate($c);
        });

        return back()->with('success', __('এন্ট্রি মুছে ফেলা হয়েছে।'));
    }

    /** SMS due reminder (তাগাদা) for one contact or all receivables */
    public function remind(Request $request, SmsService $sms)
    {
        $shop = Tenant::shop();
        $contacts = $request->filled('contact_id') ? Contact::whereKey($request->contact_id)->get() : Contact::where('balance', '>', 0)->whereNotNull('phone')->get();
        $sent = 0;
        $err = null;
        foreach ($contacts as $c) {
            if (! $c->phone || $c->balance <= 0) {
                continue;
            }
            $msg = $request->input('message') ?: __('প্রিয় :name, :shop-এ আপনার বাকি :amount। অনুগ্রহ করে দ্রুত পরিশোধ করুন। ধন্যবাদ।');
            $msg = strtr($msg, [':name' => $c->name, ':shop' => $shop->name, ':amount' => taka($c->balance)]);
            $r = $sms->send($c->phone, $msg, 'due_reminder', $shop);
            $sent += $r['sent'];
            $err = $r['error'] ?? $err;
            $shop->refresh();
        }

        return back()->with($sent ? 'success' : 'error', $sent ? __(':n জনকে তাগাদা পাঠানো হয়েছে।', ['n' => num($sent)]) : ($err ?? __('কাউকে পাঠানো যায়নি।')));
    }

    public function statement(Request $request, Contact $contact, PdfService $pdf)
    {
        $from = $request->date('from');
        $to = $request->date('to');
        $opening = $from ? (float) DueEntry::where('contact_id', $contact->id)->where('entry_date', '<', $from)->sum('amount') : 0;
        $entries = DueEntry::where('contact_id', $contact->id)->when($from, fn ($q) => $q->whereDate('entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('entry_date', '<=', $to))->orderBy('entry_date')->orderBy('id')->get();
        $data = compact('contact', 'entries', 'opening', 'from', 'to');
        if ($request->pdf) {
            return $pdf->download('pdf.statement', $data, 'statement-'.$contact->id.'.pdf');
        }

        return view('duebook.statement', $data);
    }
}
