<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('shop_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30); // low_stock, expiry, due, online_order, system, payment
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('url')->nullable();
            $t->string('dedupe_key')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->unique(['shop_id', 'dedupe_key']);
            $t->index(['shop_id', 'read_at']);
        });

        // SMS balance purchases, mobile recharge requests and package renewals; paid manually (TrxID) or by gateway.
        Schema::create('topups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20); // sms, recharge, subscription
            $t->decimal('amount', 12, 2);
            $t->unsignedInteger('sms_count')->default(0);
            $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $t->string('phone', 20)->nullable();      // recharge number
            $t->string('operator', 20)->nullable();   // gp, robi, airtel, banglalink, teletalk
            $t->string('connection', 10)->nullable(); // prepaid / postpaid
            $t->string('payment_method', 20)->nullable();
            $t->string('trx_id', 100)->nullable();
            $t->string('gateway', 20)->nullable();     // manual, paygate, custom
            $t->string('gateway_ref', 100)->nullable();
            $t->string('status', 20)->default('pending'); // pending, paid, approved, rejected, completed
            $t->text('note')->nullable();
            $t->text('admin_note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topups');
        Schema::dropIfExists('shop_notifications');
        Schema::dropIfExists('sms_templates');
    }
};
