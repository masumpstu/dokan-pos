<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Shop;
use App\Models\User;
use App\Services\CashService;
use App\Services\DueService;
use App\Services\InvoiceService;
use App\Services\ShopService;
use App\Services\StockService;
use App\Support\Settings;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/** Demo shop with realistic Bangla data. Login: 01700000000 / 123456 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('phone', '01700000000')->exists()) {
            return;
        }
        $owner = User::create(['name' => 'করিম উদ্দিন', 'phone' => '01700000000', 'email' => 'demo@dokan.test', 'password' => '123456', 'phone_verified_at' => now()]);
        $shop = app(ShopService::class)->create($owner, ['name' => 'করিম জেনারেল স্টোর', 'slug' => 'karim-store', 'business_type' => 'মুদি দোকান']);
        $shop->update(['address' => 'বাড়ি ১২, রোড ৫, মিরপুর-১০, ঢাকা', 'phone' => '01700000000', 'sms_balance' => 200, 'plan_expires_at' => now()->addYear()]);
        Auth::login($owner);
        Tenant::set($shop);
        Settings::setShop(['store_title' => 'করিম জেনারেল স্টোর', 'store_tagline' => 'নিত্যপ্রয়োজনীয় সব পণ্য, ঘরে বসে', 'invoice_footer' => 'আমাদের থেকে কেনার জন্য ধন্যবাদ! আবার আসবেন।']);

        $stock = app(StockService::class);
        $catalog = [
            'চাল ও ডাল' => [['মিনিকেট চাল', 'কেজি', 62, 70, 66, 300], ['নাজিরশাইল চাল', 'কেজি', 72, 82, 78, 200], ['মসুর ডাল (মোটা)', 'কেজি', 98, 110, 105, 80], ['মুগ ডাল', 'কেজি', 140, 160, 152, 40]],
            'তেল ও মসলা' => [['সয়াবিন তেল ৫ লিটার', 'বোতল', 780, 850, 820, 30], ['সরিষার তেল ১ লিটার', 'বোতল', 240, 270, 260, 25], ['হলুদ গুঁড়া ২০০ গ্রাম', 'প্যাকেট', 55, 70, 65, 50], ['মরিচ গুঁড়া ২০০ গ্রাম', 'প্যাকেট', 65, 80, 75, 50]],
            'পানীয়' => [['মিনারেল ওয়াটার ৫০০ মিলি', 'বোতল', 12, 20, 15, 120], ['চা পাতা ৪০০ গ্রাম', 'প্যাকেট', 190, 220, 210, 35], ['গুঁড়া দুধ ৫০০ গ্রাম', 'প্যাকেট', 380, 420, 405, 20]],
            'প্রসাধনী' => [['সাবান (লাক্স)', 'পিস', 58, 70, 65, 60], ['টুথপেস্ট ২০০ গ্রাম', 'পিস', 120, 145, 135, 40], ['শ্যাম্পু ৩৪০ মিলি', 'বোতল', 380, 450, 420, 15], ['ডিটারজেন্ট ১ কেজি', 'প্যাকেট', 140, 165, 155, 45]],
            'স্ন্যাকস' => [['চানাচুর ২৫০ গ্রাম', 'প্যাকেট', 50, 65, 60, 70], ['বিস্কুট ফ্যামিলি প্যাক', 'প্যাকেট', 95, 120, 110, 40], ['নুডুলস ৮ প্যাক', 'প্যাকেট', 150, 180, 170, 4]],
        ];
        $products = [];
        foreach ($catalog as $cat => $items) {
            $c = Category::create(['name' => $cat]);
            foreach ($items as $i => [$name, $unit, $pp, $sp, $wp, $qty]) {
                $p = Product::create(['category_id' => $c->id, 'name' => $name, 'unit' => $unit, 'purchase_price' => $pp, 'sale_price' => $sp, 'wholesale_price' => $wp,
                    'low_stock_alert' => 10, 'is_online' => true, 'is_featured' => $i === 0, 'barcode' => '2'.str_pad((string) (1000 + count($products)), 12, '0', STR_PAD_LEFT),
                    'description' => $name.' — '.__('উন্নত মানের পণ্য।'), 'expiry_date' => $cat === 'পানীয়' ? now()->addDays(20 + $i * 30)->toDateString() : null]);
                $stock->move($p, $qty, 'opening', $p, __('শুরুর স্টক'), $pp);
                $products[] = $p;
            }
        }
        $phone = Product::create(['name' => 'মোবাইল চার্জার (ফাস্ট)', 'unit' => 'পিস', 'purchase_price' => 350, 'sale_price' => 550, 'warranty_days' => 180, 'is_online' => true, 'has_variants' => true]);
        foreach ([['সাদা', 10], ['কালো', 8]] as [$v, $q]) {
            $var = $phone->variants()->create(['name' => $v, 'purchase_price' => 350, 'sale_price' => 550, 'stock' => 0]);
            $stock->move($phone, $q, 'opening', $phone, __('শুরুর স্টক'), 350, $var->id);
        }

        $due = app(DueService::class);
        $customers = collect([['রহিম মিয়া', '01811000001', 1200], ['সালমা বেগম', '01911000002', 0], ['জামাল হোসেন', '01611000003', 450], ['নাসরিন আক্তার', '01511000004', 0], ['কামাল ভাই (হোটেল)', '01311000005', 3000]])
            ->map(function ($c) use ($due) {
                $m = Contact::create(['type' => 'customer', 'name' => $c[0], 'phone' => $c[1], 'address' => 'মিরপুর, ঢাকা', 'opening_balance' => $c[2]]);
                $due->record($m, 'opening', $c[2], $m, __('শুরুর বাকি'), null, now()->subDays(40));

                return $m;
            });
        $suppliers = collect([['এসিআই ডিস্ট্রিবিউটর', '01711100001', 5000], ['মেঘনা ট্রেডার্স', '01711100002', 0]])->map(function ($c) use ($due) {
            $m = Contact::create(['type' => 'supplier', 'name' => $c[0], 'phone' => $c[1], 'address' => 'কারওয়ান বাজার, ঢাকা', 'opening_balance' => -$c[2]]);
            $due->record($m, 'opening', -$c[2], $m, __('শুরুর বাকি'), null, now()->subDays(40));

            return $m;
        });
        $emp = Contact::create(['type' => 'employee', 'name' => 'সুমন (সেলসম্যান)', 'phone' => '01722200001', 'designation' => 'সেলসম্যান', 'salary' => 9000]);

        app(CashService::class)->record('in', 20000, 'opening', null, __('শুরুর ক্যাশ'), 'cash', now()->subDays(31));
        $inv = app(InvoiceService::class);
        // purchases
        foreach ([[0, 25], [8, 15]] as $k => [$from, $n]) {
            $items = collect($products)->slice($from, 4)->map(fn ($p) => ['product_id' => $p->id, 'qty' => 10 + $k * 5, 'unit_price' => $p->purchase_price])->values()->all();
            $inv->save(['type' => 'purchase', 'items' => $items, 'contact_id' => $suppliers[$k]->id, 'payment_type' => 'partial', 'paid' => 3000, 'invoice_date' => now()->subDays($n)]);
        }
        // 30 days of sales
        mt_srand(42);
        for ($d = 29; $d >= 0; $d--) {
            for ($n = 0, $max = mt_rand(2, 5); $n < $max; $n++) {
                $pick = collect($products)->random(mt_rand(1, 4));
                $items = $pick->map(fn ($p) => ['product_id' => $p->id, 'qty' => mt_rand(1, 3)])->values()->all();
                $dueSale = mt_rand(1, 6) === 1;
                try {
                    $inv->save(['type' => 'sale', 'items' => $items, 'payment_type' => $dueSale ? 'partial' : (mt_rand(1, 5) === 1 ? 'bkash' : 'cash'),
                        'paid' => $dueSale ? 50 : 0, 'contact_id' => $dueSale ? $customers->random()->id : null,
                        'invoice_date' => now()->subDays($d)->setTime(mt_rand(9, 21), mt_rand(0, 59))]);
                } catch (\Throwable $e) {
                    // out of stock in demo data: skip
                }
            }
        }
        $inv->save(['type' => 'quick_sale', 'amount' => 250, 'cost' => 180, 'payment_type' => 'cash', 'note' => 'ফ্লেক্সিলোড', 'invoice_date' => now()->subDays(2)]);
        // expenses & incomes
        ExpenseCategory::ensureDefaults();
        $cash = app(CashService::class);
        foreach ([['দোকান ভাড়া', 12000, 25], ['বিদ্যুৎ বিল', 2300, 20], ['নাস্তা/আপ্যায়ন', 450, 3], ['পরিবহন', 800, 10]] as [$c, $a, $ago]) {
            $e = Expense::create(['kind' => 'expense', 'expense_category_id' => ExpenseCategory::where('name', $c)->value('id'), 'amount' => $a, 'expense_date' => now()->subDays($ago)->toDateString(), 'note' => $c, 'user_id' => $owner->id]);
            $cash->record('out', $a, 'expense', $e, $c, 'cash', now()->subDays($ago));
        }
        $e = Expense::create(['kind' => 'income', 'expense_category_id' => ExpenseCategory::where('name', 'কমিশন')->value('id'), 'amount' => 600, 'expense_date' => now()->subDays(5)->toDateString(), 'note' => 'কোম্পানি কমিশন']);
        $cash->record('in', 600, 'income', $e, 'কমিশন', 'cash', now()->subDays(5));
        // due collection
        $c = $customers[0];
        $entry = $due->record($c, 'received', -500, null, null, 'cash', now()->subDays(1));
        $cash->record('in', 500, 'due_received', $entry, __('বাকি আদায়').' — '.$c->name, 'cash', now()->subDays(1), $c->id);
        PromoCode::create(['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'min_order' => 300]);
        Auth::logout();
        Tenant::set(null);
    }
}
