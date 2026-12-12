<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'kind', 'name'])]
class ExpenseCategory extends Model
{
    use BelongsToShop;

    public const DEFAULTS = [
        'expense' => ['দোকান ভাড়া', 'বিদ্যুৎ বিল', 'কর্মচারীর বেতন', 'পরিবহন', 'নাস্তা/আপ্যায়ন', 'ইন্টারনেট ও মোবাইল', 'মেরামত', 'অন্যান্য'],
        'income' => ['কমিশন', 'সার্ভিস চার্জ', 'ভাড়া আয়', 'অন্যান্য আয়'],
    ];

    public static function ensureDefaults(): void
    {
        foreach (self::DEFAULTS as $kind => $names) {
            if (! static::where('kind', $kind)->exists()) {
                foreach ($names as $n) {
                    static::create(['kind' => $kind, 'name' => $n]);
                }
            }
        }
    }
}
