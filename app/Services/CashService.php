<?php

namespace App\Services;

use App\Models\CashTransaction;
use Illuminate\Database\Eloquent\Model;

class CashService
{
    public function record(string $direction, float $amount, string $source, ?Model $ref = null, ?string $note = null, string $method = 'cash', $date = null, ?int $contactId = null): ?CashTransaction
    {
        $amount = round(abs($amount), 2);
        if ($amount < 0.005) {
            return null;
        }

        return CashTransaction::create([
            'direction' => $direction, 'amount' => $amount, 'source' => $source, 'payment_method' => $method ?: 'cash',
            'reference_type' => $ref?->getMorphClass(), 'reference_id' => $ref?->getKey(), 'contact_id' => $contactId,
            'note' => $note, 'txn_date' => $date ?? now(), 'user_id' => auth()->id(),
            'shop_id' => $ref?->shop_id ?? \App\Support\Tenant::id(),
        ]);
    }

    public function removeFor(Model $ref): void
    {
        CashTransaction::where('reference_type', $ref->getMorphClass())->where('reference_id', $ref->getKey())->delete();
    }

    public function balance($until = null): float
    {
        return (float) CashTransaction::when($until, fn ($q) => $q->where('txn_date', '<=', $until))
            ->selectRaw("COALESCE(SUM(CASE WHEN direction='in' THEN amount ELSE -amount END),0) b")->value('b');
    }
}
