<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\DueEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Due book. Sign rule: amount > 0 increases what the contact owes us (receivable),
 * amount < 0 increases what we owe them (payable). contact.balance = sum of entries.
 */
class DueService
{
    public function record(Contact $contact, string $type, float $amount, ?Model $ref = null, ?string $note = null, ?string $method = null, $date = null): ?DueEntry
    {
        $amount = round($amount, 2);
        if (abs($amount) < 0.005) {
            return null;
        }

        return DB::transaction(function () use ($contact, $type, $amount, $ref, $note, $method, $date) {
            $c = Contact::withTrashed()->lockForUpdate()->find($contact->id);
            $c->balance = round((float) $c->balance + $amount, 2);
            $c->save();
            $contact->balance = $c->balance;

            return DueEntry::create([
                'shop_id' => $c->shop_id, 'contact_id' => $c->id, 'type' => $type, 'amount' => $amount, 'balance_after' => $c->balance,
                'reference_type' => $ref?->getMorphClass(), 'reference_id' => $ref?->getKey(), 'payment_method' => $method,
                'note' => $note, 'entry_date' => $date ?? now(), 'user_id' => auth()->id(),
            ]);
        });
    }

    /** Remove the entries of a document (invoice edit/delete) and rebuild the contact's running balance. */
    public function removeFor(Model $ref): void
    {
        $contactIds = DueEntry::where('reference_type', $ref->getMorphClass())->where('reference_id', $ref->getKey())->pluck('contact_id')->unique();
        DueEntry::where('reference_type', $ref->getMorphClass())->where('reference_id', $ref->getKey())->delete();
        foreach ($contactIds as $id) {
            if ($c = Contact::withTrashed()->find($id)) {
                $this->recalculate($c);
            }
        }
    }

    public function recalculate(Contact $contact): void
    {
        DB::transaction(function () use ($contact) {
            $bal = 0.0;
            foreach (DueEntry::where('contact_id', $contact->id)->orderBy('entry_date')->orderBy('id')->get() as $e) {
                $bal = round($bal + (float) $e->amount, 2);
                if ((float) $e->balance_after !== $bal) {
                    $e->update(['balance_after' => $bal]);
                }
            }
            $contact->forceFill(['balance' => $bal])->save();
        });
    }
}
