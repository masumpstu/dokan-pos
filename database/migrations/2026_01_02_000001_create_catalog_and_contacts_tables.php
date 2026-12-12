<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('image')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('name', 50);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('sku', 60)->nullable();
            $t->string('barcode', 60)->nullable();
            $t->string('unit', 30)->default('পিস');
            $t->string('image')->nullable();
            $t->json('gallery')->nullable();
            $t->decimal('purchase_price', 14, 2)->default(0);
            $t->decimal('sale_price', 14, 2)->default(0);
            $t->decimal('wholesale_price', 14, 2)->nullable();
            $t->decimal('online_price', 14, 2)->nullable();
            $t->decimal('stock', 14, 3)->default(0);
            $t->decimal('low_stock_alert', 14, 3)->default(0);
            $t->date('expiry_date')->nullable();
            $t->unsignedInteger('warranty_days')->default(0);
            $t->decimal('vat_percent', 5, 2)->default(0);
            $t->boolean('has_variants')->default(false);
            $t->boolean('track_stock')->default(true);
            $t->boolean('is_online')->default(false);
            $t->boolean('is_featured')->default(false);
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['shop_id', 'name']);
            $t->unique(['shop_id', 'barcode']);
        });

        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name'); // e.g. "লাল / XL"
            $t->string('barcode', 60)->nullable()->index();
            $t->decimal('purchase_price', 14, 2)->default(0);
            $t->decimal('sale_price', 14, 2)->default(0);
            $t->decimal('stock', 14, 3)->default(0);
            $t->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->string('type', 30); // opening, purchase, sale, sale_return, purchase_return, adjust_in, adjust_out, online_order, damage
            $t->decimal('qty', 14, 3); // + in / - out
            $t->decimal('unit_cost', 14, 2)->default(0);
            $t->decimal('balance_after', 14, 3)->default(0);
            $t->nullableMorphs('reference');
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['shop_id', 'created_at']);
        });

        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->enum('type', ['customer', 'supplier', 'employee']);
            $t->string('name');
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->string('photo')->nullable();
            $t->string('designation')->nullable(); // employees
            $t->decimal('salary', 14, 2)->default(0); // employees, monthly
            $t->decimal('opening_balance', 14, 2)->default(0); // + they owe us, - we owe them
            $t->decimal('balance', 14, 2)->default(0);        // running due balance (same sign rule)
            $t->text('note')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['shop_id', 'type']);
            $t->index(['shop_id', 'phone']);
        });

        // Due book (বাকির খাতা): every change in what a contact owes. amount: + receivable / - payable.
        Schema::create('due_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30); // opening, sale_due, purchase_due, received, gave, new_due, return, adjust
            $t->decimal('amount', 14, 2);
            $t->decimal('balance_after', 14, 2)->default(0);
            $t->nullableMorphs('reference');
            $t->string('payment_method', 20)->nullable();
            $t->string('note')->nullable();
            $t->timestamp('entry_date')->useCurrent();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['shop_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        foreach (['due_entries', 'contacts', 'stock_movements', 'product_variants', 'products', 'units', 'categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
