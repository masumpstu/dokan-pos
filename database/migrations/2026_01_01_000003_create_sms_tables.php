<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('phone', 20);
            $t->text('message');
            $t->string('type', 30)->default('general'); // otp, invoice, due_reminder, marketing, general
            $t->unsignedSmallInteger('segments')->default(1);
            $t->string('status', 20)->default('sent'); // sent, failed, queued
            $t->text('response')->nullable();
            $t->timestamps();
            $t->index(['shop_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
