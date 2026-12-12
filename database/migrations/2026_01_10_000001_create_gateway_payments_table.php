<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->nullable()->constrained()->cascadeOnDelete();
            $t->morphs('payable'); // topup or online_order
            $t->string('scope', 10)->default('platform'); // platform (money to super admin) | shop (money to shop's own gateway)
            $t->string('gateway', 20);
            $t->string('reference', 60)->unique();
            $t->string('gateway_id', 120)->nullable()->index();
            $t->decimal('amount', 14, 2);
            $t->string('status', 20)->default('pending'); // pending, paid, failed, cancelled
            $t->text('checkout_url')->nullable();
            $t->json('raw')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_payments');
    }
};
