<?php

namespace Tests\Feature;

use App\Models\Otp;
use App\Models\User;
use App\Services\ShopService;
use App\Support\Settings;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginMethodsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        touch(storage_path('installed'));
        $this->seed(PlatformSeeder::class);
        $this->user = User::create(['name' => 'U', 'phone' => '01712345678', 'email' => 'u@test.com', 'password' => 'secret12']);
        app(ShopService::class)->create($this->user, ['name' => 'S', 'slug' => 's']);
    }

    protected function setCode(string $id, string $purpose = 'login'): void
    {
        Otp::where('phone', $id)->update(['code_hash' => Hash::make('123456')]);
    }

    public function test_phone_and_email_password_login(): void
    {
        $this->post('/login', ['login' => '০১৭১২৩৪৫৬৭৮', 'password' => 'secret12'])->assertRedirect(route('dashboard'));
        $this->post('/logout');
        $this->post('/login', ['login' => 'u@test.com', 'password' => 'secret12'])->assertRedirect(route('dashboard'));
    }

    public function test_email_login_can_be_switched_off(): void
    {
        Settings::set(['login_email' => '0']);
        $this->post('/login', ['login' => 'u@test.com', 'password' => 'secret12'])->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_password_login_can_be_switched_off(): void
    {
        Settings::set(['login_password' => '0']);
        $this->post('/login', ['login' => '01712345678', 'password' => 'secret12'])->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_sms_otp_login_and_switch(): void
    {
        $this->post('/login/otp', ['phone' => '01712345678'])->assertRedirect();
        $this->setCode('01712345678');
        $this->post('/login/otp/verify', ['code' => '000000'])->assertSessionHas('error');
        $this->post('/login/otp/verify', ['code' => '123456'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->user);

        $this->post('/logout');
        Settings::set(['login_otp' => '0']);
        $this->post('/login/otp', ['phone' => '01712345678'])->assertForbidden();
    }

    public function test_email_otp_login_only_when_enabled(): void
    {
        $this->post('/login/otp', ['phone' => 'u@test.com'])->assertForbidden();
        Settings::set(['login_email_otp' => '1']);
        $this->post('/login/otp', ['phone' => 'u@test.com'])->assertRedirect();
        $this->setCode('u@test.com');
        $this->post('/login/otp/verify', ['code' => '123456'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_registration_with_otp(): void
    {
        $this->post('/register', ['name' => 'N', 'shop_name' => 'New Shop', 'phone' => '01812345678', 'password' => 'abc123', 'password_confirmation' => 'abc123'])
            ->assertRedirect(route('register.verify'));
        $this->setCode('01812345678');
        $this->post('/register/verify', ['code' => '123456'])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('shops', ['name' => 'New Shop']);
    }
}
