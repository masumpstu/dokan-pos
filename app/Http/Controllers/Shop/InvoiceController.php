<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Services\PdfService;
use App\Services\Sms\SmsService;
use App\Support\Tenant;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    protected function guard(Invoice $invoice, string $action = 'view'): void
    {
        $module = in_array($invoice->type, ['purchase', 'purchase_return']) ? 'purchases' : 'sales';
        abort_unless(can_do("$module.$action"), 403);
    }

    public function show(Invoice $invoice)
    {
        $this->guard($invoice);
        $invoice->load('items.product', 'contact', 'user', 'returns', 'returnOf');

        return view('invoices.show', compact('invoice'));
    }

    public function print(Request $request, Invoice $invoice)
    {
        $this->guard($invoice);
        $size = in_array($request->size, ['58mm', '80mm', 'a4']) ? $request->size : setting('printer_type', '80mm');
        $invoice->load('items', 'contact', 'user');

        return view('invoices.print', ['invoice' => $invoice, 'size' => $size, 'auto' => $request->boolean('auto')]);
    }

    public function pdf(Invoice $invoice, PdfService $pdf)
    {
        $this->guard($invoice);

        return $pdf->download('pdf.invoice', ['invoice' => $invoice->load('items', 'contact')], $invoice->number.'.pdf');
    }

    /** Public, signed link sent to customers by SMS / WhatsApp */
    public function public(Request $request, Invoice $invoice)
    {
        $inv = Invoice::withoutGlobalScopes()->with(['items', 'contact', 'shop'])->findOrFail($invoice->id);
        Tenant::set($inv->shop);

        return view('invoices.print', ['invoice' => $inv, 'size' => 'a4', 'auto' => false, 'public' => true]);
    }

    public function sms(Invoice $invoice, SmsService $sms)
    {
        $this->guard($invoice);
        $phone = $invoice->partyPhone();
        if (! $phone) {
            return back()->with('error', __('কাস্টমারের মোবাইল নম্বর নেই।'));
        }
        $shop = Tenant::shop();
        $msg = __(':shop: ইনভয়েস :no, মোট :total, পরিশোধ :paid, বাকি :due। বিস্তারিত: :url', [
            'shop' => $shop->name, 'no' => $invoice->number, 'total' => taka($invoice->total), 'paid' => taka($invoice->paid),
            'due' => taka($invoice->due), 'url' => $invoice->publicUrl(),
        ]);
        $r = $sms->send($phone, $msg, 'invoice', $shop);

        return back()->with($r['sent'] ? 'success' : 'error', $r['sent'] ? __('এসএমএস পাঠানো হয়েছে।') : $r['error']);
    }

    public function destroy(Invoice $invoice, InvoiceService $service)
    {
        $this->guard($invoice, 'delete');
        $type = $invoice->type;
        $service->delete($invoice);

        return redirect()->route($type === 'purchase' ? 'ledger.purchases' : 'ledger.sales')->with('success', __('ইনভয়েস রিসাইকেল বিনে পাঠানো হয়েছে। স্টক ও হিসাব ফেরত গেছে।'));
    }

    public function returnForm(Invoice $invoice)
    {
        $this->guard($invoice, 'edit');
        abort_unless(in_array($invoice->type, ['sale', 'purchase']), 404);

        return view('invoices.return', ['invoice' => $invoice->load('items', 'contact')]);
    }

    public function returnStore(Request $request, Invoice $invoice, InvoiceService $service)
    {
        $this->guard($invoice, 'edit');
        $data = $request->validate(['lines' => 'required|array', 'lines.*' => 'nullable|numeric|min:0', 'refund' => 'required|in:cash,due', 'note' => 'nullable|string|max:500']);
        $ret = $service->makeReturn($invoice, array_map(fn ($v) => (float) toEn($v), $data['lines']), $data['refund'], $data['note'] ?? null);

        return redirect()->route('invoices.show', $ret)->with('success', __('ফেরত সম্পন্ন হয়েছে।'));
    }
}
