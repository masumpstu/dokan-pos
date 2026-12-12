<?php

namespace App\Services;

/**
 * Pure money maths for invoices (no database) so it can be unit-tested.
 *
 *   line total   = qty × unit price − line discount        (never below 0)
 *   subtotal     = Σ line totals
 *   discount     = amount, or percent × subtotal            (capped at subtotal)
 *   vat          = Σ line total × item VAT%  +  (subtotal − discount) × invoice VAT%
 *   total        = subtotal − discount + vat + shipping
 *   paid         = total for cash/MFS/card, 0 for due, the given amount (≤ total) for partial
 *   due          = total − paid;  change = cash given − total (when given > total)
 */
class InvoiceCalculator
{
    public const FULL_PAY = ['cash', 'bkash', 'nagad', 'rocket', 'card', 'bank'];

    public static function r($v): float
    {
        return round((float) $v + 0.0, 2);
    }

    public static function calculate(array $items, array $o = []): array
    {
        $lines = [];
        $subtotal = $itemDisc = $itemVat = 0.0;
        foreach ($items as $i => $it) {
            $qty = max(0, (float) ($it['qty'] ?? 0));
            $price = max(0, (float) ($it['unit_price'] ?? 0));
            $gross = static::r($qty * $price);
            $disc = min($gross, max(0, static::r($it['discount'] ?? 0)));
            $total = static::r($gross - $disc);
            $vat = static::r($total * max(0, (float) ($it['vat_percent'] ?? 0)) / 100);
            $lines[$i] = ['qty' => $qty, 'unit_price' => $price, 'gross' => $gross, 'discount' => $disc, 'total' => $total, 'vat' => $vat];
            $subtotal += $total;
            $itemDisc += $disc;
            $itemVat += $vat;
        }
        $subtotal = static::r($subtotal);
        if (array_key_exists('amount', $o) && ! $items) {
            $subtotal = static::r(max(0, (float) $o['amount'])); // quick sale: amount only
        }
        $dType = ($o['discount_type'] ?? 'amount') === 'percent' ? 'percent' : 'amount';
        $dVal = max(0, (float) ($o['discount_value'] ?? 0));
        $discount = $dType === 'percent' ? static::r($subtotal * min(100, $dVal) / 100) : static::r($dVal);
        $discount = min($discount, $subtotal);
        $vatPct = max(0, (float) ($o['vat_percent'] ?? 0));
        $vat = static::r($itemVat + ($subtotal - $discount) * $vatPct / 100);
        $shipping = max(0, static::r($o['shipping'] ?? 0));
        $total = static::r($subtotal - $discount + $vat + $shipping);

        $type = $o['payment_type'] ?? 'cash';
        $given = max(0, static::r($o['paid'] ?? 0));
        if ($type === 'due') {
            $paid = 0.0;
        } elseif ($type === 'partial') {
            $paid = min($given, $total);
        } else { // cash / mobile banking / card: full payment
            $paid = $total;
        }
        $change = $type !== 'due' && $type !== 'partial' && $given > $total ? static::r($given - $total) : 0.0;

        return [
            'lines' => $lines, 'subtotal' => $subtotal, 'item_discount' => static::r($itemDisc), 'discount_type' => $dType,
            'discount_value' => $dVal, 'discount' => $discount, 'vat_percent' => $vatPct, 'vat' => $vat, 'shipping' => $shipping,
            'total' => $total, 'paid' => static::r($paid), 'due' => static::r($total - $paid), 'change' => $change,
        ];
    }

    /** Gross profit of a sale = net sale (without VAT & shipping) − cost of goods */
    public static function profit(float $total, float $vat, float $shipping, float $cost): float
    {
        return static::r($total - $vat - $shipping - $cost);
    }
}
