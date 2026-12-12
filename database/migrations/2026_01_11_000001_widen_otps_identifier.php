<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// OTP codes can now go to an e-mail address as well as a phone number.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('otps', function (Blueprint $t) {
            $t->string('phone', 150)->change();
        });
    }

    public function down(): void {}
};
