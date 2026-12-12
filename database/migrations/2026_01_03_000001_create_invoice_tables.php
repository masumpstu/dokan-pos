<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); // sale, purchase, quick_sale, sale_return, purchase_return
            $t->string('number', 40);
            $t->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $t->string('customer_name')->nullable(); // walk-in name/phone when no contact
            $t->string('customer_phone', 20)->nullable();
            $t->timestamp('invoice_date')->useCurrent();
            $t->decimal('subtotal', 14, 2)->default(0);       // sum of line totals after item discounts
            $t->decimal('item_discount', 14, 2)->default(0);  // sum of per-item discounts (info)
            $t->string('discount_type', 10)->default('amount'); // amount | percent
            $t->decimal('discount_value', 14, 2)->default(0);
            $t->decimal('discount', 14, 2)->default(0);       // invoice-level discount amount
            $t->decimal('vat_percent', 5, 2)->default(0);
            $t->decimal('vat', 14, 2)->default(0);            // item VAT + invoice VAT
            $t->decimal('shipping', 14, 2)->default(0);
            $t->decimal('total', 14, 2)->default(0);
            $t->decimal('paid', 14, 2)->default(0);
            $t->decimal('due', 14, 2)->default(0);
            $t->decimal('cost_total', 14, 2)->default(0);     // cost of goods (sales) for profit
            $t->string('payment_method', 20)->default('cash'); // cash, bkash, nagad, rocket, card, bank
            $t->string('payment_ref', 100)->nullable();
            $t->string('price_tier', 12)->default('retail'); // retail | wholesale
            $t->string('status', 20)->default('completed'); // completed, returned, partial_return
            $t->string('source', 20)->default('pos');      // pos, quick, online, sync
            $t->foreignId('return_of_id')->nullable()->constrained('invoices')->nullOnDelete();
            $t->text('note')->nullable();
            $t->string('client_uuid', 40)->nullable(); // offline POS sync de-duplication
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['shop_id', 'number']);
            $t->unique(['shop_id', 'client_uuid']);
            $t->index(['shop_id', 'type', 'invoice_date']);
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->string('name');
            $t->string('unit', 30)->nullable();
            $t->decimal('qty', 14, 3);
            $t->decimal('unit_price', 14, 2);
            $t->decimal('unit_cost', 14, 2)->default(0);
            $t->decimal('discount', 14, 2)->default(0); // per-line discount amount
            $t->decimal('vat_percent', 5, 2)->default(0);
            $t->decimal('vat', 14, 2)->default(0);
            $t->decimal('total', 14, 2);                // qty*price - discount (VAT excluded)
            $t->decimal('new_sale_price', 14, 2)->nullable(); // purchase: update product sale price
            $t->string('serial', 100)->nullable();
            $t->date('warranty_until')->nullable();
            $t->decimal('returned_qty', 14, 3)->default(0);
            $t->timestamps();
        });

        // Cashbox: every money in/out
        Schema::create('cash_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->enum('direction', ['in', 'out']);
            $t->decimal('amount', 14, 2);
            $t->string('source', 30); // sale, purchase, expense, income, due_received, due_paid, salary, sale_return, purchase_return, manual, online_order
            $t->string('payment_method', 20)->default('cash');
            $t->nullableMorphs('reference');
            $t->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamp('txn_date')->useCurrent();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['shop_id', 'txn_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
