<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\SmsLog;
use App\Models\SmsTemplate;
use App\Services\Sms\SmsService;
use App\Support\Tenant;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    public function index(Request $request)
    {
        $type = in_array($request->type, ['customer', 'supplier', 'employee']) ? $request->type : 'customer';
        $contacts = Contact::where('type', $type)->whereNotNull('phone')->where('phone', '!=', '')
            ->when($request->due, fn ($q) => $q->where('balance', '>', 0))->orderBy('name')->get(['id', 'name', 'phone', 'balance']);
        $templates = SmsTemplate::latest()->get();
        $logs = SmsLog::latest()->paginate(20, ['*'], 'logs')->withQueryString();

        return view('sms.index', compact('contacts', 'templates', 'logs', 'type'));
    }

    public function send(Request $request, SmsService $sms)
    {
        $data = $request->validate(['message' => 'required|string|max:1000', 'contacts' => 'nullable|array', 'contacts.*' => 'integer', 'numbers' => 'nullable|string|max:5000']);
        $shop = Tenant::shop();
        $list = Contact::whereIn('id', $data['contacts'] ?? [])->get(['name', 'phone', 'balance']);
        $extra = preg_split('/[\s,;]+/', (string) ($data['numbers'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        $personal = str_contains($data['message'], '{name}') || str_contains($data['message'], '{due}');
        $sent = $failed = 0;
        $error = null;
        if ($personal) {
            foreach ($list as $c) {
                $msg = strtr($data['message'], ['{name}' => $c->name, '{due}' => taka(max(0, $c->balance)), '{shop}' => $shop->name]);
                $r = $sms->send($c->phone, $msg, 'marketing', $shop->refresh());
                $sent += $r['sent'];
                $failed += $r['failed'];
                $error ??= $r['error'];
            }
            $phones = $extra;
        } else {
            $phones = array_merge($list->pluck('phone')->all(), $extra);
        }
        if ($phones) {
            $r = $sms->send($phones, strtr($data['message'], ['{shop}' => $shop->name, '{name}' => '', '{due}' => '']), 'marketing', $shop->refresh());
            $sent += $r['sent'];
            $failed += $r['failed'];
            $error ??= $r['error'];
        }

        return back()->with($sent ? 'success' : 'error', $sent ? __(':s টি এসএমএস পাঠানো হয়েছে', ['s' => num($sent)]).($failed ? ', '.num($failed).' '.__('টি যায়নি') : '') : ($error ?? __('কোনো নম্বর বাছাই করা হয়নি')));
    }

    public function saveTemplate(Request $request)
    {
        SmsTemplate::create($request->validate(['name' => 'required|string|max:100', 'body' => 'required|string|max:1000']));

        return back()->with('success', __('টেমপ্লেট সেভ হয়েছে।'));
    }

    public function deleteTemplate(SmsTemplate $template)
    {
        $template->delete();

        return back();
    }
}
