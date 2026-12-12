<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('price', 12, 2)->default(0);
            $t->unsignedInteger('duration_days')->default(30);
            $t->unsignedInteger('max_products')->default(0); // 0 = unlimited
            $t->unsignedInteger('max_users')->default(0);
            $t->unsignedInteger('free_sms')->default(0);
            $t->boolean('online_shop')->default(true);
            $t->json('features')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('shops', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->string('business_type')->nullable();
            $t->string('logo')->nullable();
            $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $t->date('plan_expires_at')->nullable();
            $t->integer('sms_balance')->default(0);
            $t->string('custom_domain')->nullable()->unique();
            $t->enum('status', ['active', 'suspended', 'pending'])->default('active');
            $t->unsignedBigInteger('owner_id')->nullable();
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 20)->nullable()->unique();
            $t->string('email')->nullable()->unique();
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('phone_verified_at')->nullable();
            $t->string('password');
            $t->string('avatar')->nullable();
            $t->boolean('is_super_admin')->default(false);
            $t->boolean('is_active')->default(true);
            $t->foreignId('current_shop_id')->nullable()->constrained('shops')->nullOnDelete();
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('shop_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->boolean('is_owner')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['shop_id', 'user_id']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        Schema::create('otps', function (Blueprint $t) {
            $t->id();
            $t->string('phone', 20)->index();
            $t->string('purpose', 30); // register, login, reset
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });

        // shop_id NULL = platform-wide (super admin) setting
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('key');
            $t->longText('value')->nullable();
            $t->unique(['shop_id', 'key']);
        });
    }

    public function down(): void
    {
        foreach (['settings', 'otps', 'sessions', 'password_reset_tokens', 'shop_user', 'users', 'shops', 'plans'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
