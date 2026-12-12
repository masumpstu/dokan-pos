<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('number', 30);
            $t->string('customer_name');
            $t->string('phone', 20)->index();
            $t->string('email')->nullable();
            $t->text('address');
            $t->string('area', 20)->default('inside'); // inside / outside (delivery zone)
            $t->text('note')->nullable();
            $t->decimal('subtotal', 14, 2)->default(0);
            $t->decimal('delivery_charge', 14, 2)->default(0);
            $t->decimal('discount', 14, 2)->default(0);
            $t->string('promo_code', 40)->nullable();
            $t->decimal('total', 14, 2)->default(0);
            $t->string('payment_method', 20)->default('cod'); // cod, online
            $t->string('payment_status', 20)->default('unpaid'); // unpaid, paid, failed
            $t->string('payment_ref', 100)->nullable();
            $t->string('status', 20)->default('pending'); // pending, confirmed, processing, shipped, delivered, cancelled, returned
            $t->string('courier', 20)->nullable();
            $t->string('tracking_code', 100)->nullable();
            $t->text('courier_response')->nullable();
            $t->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->unique(['shop_id', 'number']);
            $t->index(['shop_id', 'status']);
        });

        Schema::create('online_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('online_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->string('name');
            $t->decimal('qty', 14, 3);
            $t->decimal('price', 14, 2);
            $t->decimal('total', 14, 2);
        });

        Schema::create('promo_codes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('code', 40);
            $t->enum('type', ['percent', 'amount'])->default('percent');
            $t->decimal('value', 12, 2);
            $t->decimal('min_order', 12, 2)->default(0);
            $t->decimal('max_discount', 12, 2)->nullable();
            $t->unsignedInteger('max_uses')->nullable();
            $t->unsignedInteger('used')->default(0);
            $t->date('expires_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['shop_id', 'code']);
        });

        Schema::create('store_pages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('slug', 80);
            $t->string('title');
            $t->longText('body')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['shop_id', 'slug']);
        });

        Schema::create('store_visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->unsignedInteger('visits')->default(0);
            $t->unique(['shop_id', 'date']);
        });
    }

    public function down(): void
    {
        foreach (['store_visits', 'store_pages', 'promo_codes', 'online_order_items', 'online_orders'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
