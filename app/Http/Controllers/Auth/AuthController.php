<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use App\Services\ShopService;
use App\Services\Sms\SmsService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Login (phone/e-mail + password, or SMS OTP), registration with phone OTP, password reset by OTP.
 * Each method can be switched on/off by the super admin: login_password, login_email, login_otp, register_otp.
 */
class AuthController extends Controller
{
    public function __construct(protected OtpService $otp) {}

    protected function on(string $key): bool
    {
        return Settings::platform($key, '1') === '1';
    }

    protected function emailOtpOn(): bool
    {
        return Settings::platform('login_email_otp', '0') === '1' && $this->on('login_email');
    }

    public function showLogin()
    {
        return view('auth.login', [
            'passwordOn' => $this->on('login_password'), 'emailOn' => $this->on('login_email'),
            'otpOn' => $this->on('login_otp') || $this->emailOtpOn(), 'smsOtpOn' => $this->on('login_otp'), 'emailOtpOn' => $this->emailOtpOn(),
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => 'required|string|max:150', 'password' => 'required|string']);
        $key = 'login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 8)) {
            return back()->withInput()->with('error', __('অনেকবার ভুল হয়েছে, একটু পরে চেষ্টা করুন।'));
        }
        $login = trim($data['login']);
        $isEmail = str_contains($login, '@');
        if ($isEmail && ! $this->on('login_email')) {
            return back()->withInput()->with('error', __('ইমেইল দিয়ে লগইন বন্ধ আছে। মোবাইল নম্বর দিন।'));
        }
        if (! $this->on('login_password')) {
            return back()->with('error', __('পাসওয়ার্ড লগইন বন্ধ আছে। OTP দিয়ে লগইন করুন।'));
        }
        $user = $isEmail ? User::where('email', $login)->first() : User::where('phone', SmsService::normalize($login))->first();
        // Super admins can always use password login so they never lock themselves out.
        if (! $user || ! Auth::getProvider()->validateCredentials($user, ['password' => $data['password']])) {
            RateLimiter::hit($key, 300);

            return back()->withInput()->with('error', __('মোবাইল/ইমেইল বা পাসওয়ার্ড ভুল।'));
        }

        return $this->finish($request, $user);
    }

    public function sendLoginOtp(Request $request)
    {
        $data = $request->validate(['phone' => 'required|string|max:150']);
        if (str_contains($data['phone'], '@')) { // code by e-mail
            abort_unless($this->emailOtpOn(), 403);
            $phone = strtolower(trim($data['phone']));
            if (! User::where('email', $phone)->exists()) {
                return back()->withInput()->with('error', __('এই ইমেইলে কোনো অ্যাকাউন্ট নেই।'));
            }
            $err = $this->otp->sendEmail($phone, 'login');
        } else {
            abort_unless($this->on('login_otp'), 403);
            $phone = SmsService::normalize($data['phone']);
            if (! User::where('phone', $phone)->exists()) {
                return back()->withInput()->with('error', __('এই নম্বরে কোনো অ্যাকাউন্ট নেই।'));
            }
            $err = $this->otp->send($phone, 'login');
        }
        if ($err) {
            return back()->withInput()->with('error', $err);
        }
        session(['otp_phone' => $phone]);

        return redirect()->route('login', ['otp' => 1])->with('success', __('কোড পাঠানো হয়েছে।'));
    }

    public function verifyLoginOtp(Request $request)
    {
        abort_unless($this->on('login_otp') || $this->emailOtpOn(), 403);
        $data = $request->validate(['code' => 'required|string|max:10']);
        $phone = session('otp_phone');
        if (! $phone || ! $this->otp->verify($phone, 'login', $data['code'])) {
            return back()->with('error', __('কোড ভুল বা মেয়াদ শেষ।'));
        }
        $user = str_contains($phone, '@') ? User::where('email', $phone)->firstOrFail() : User::where('phone', $phone)->firstOrFail();
        session()->forget('otp_phone');

        return $this->finish($request, $user);
    }

    protected function finish(Request $request, User $user)
    {
        if ($user->is_active === false) {
            return back()->with('error', __('আপনার অ্যাকাউন্ট বন্ধ আছে।'));
        }
        Auth::login($user, $request->boolean('remember', true));
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        return redirect()->intended($user->is_super_admin && ! $user->current_shop_id ? route('admin.dashboard') : route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showRegister()
    {
        abort_unless($this->on('allow_registration'), 404);

        return view('auth.register', ['otpRequired' => $this->on('register_otp'), 'emailOn' => $this->on('login_email')]);
    }

    public function register(Request $request)
    {
        abort_unless($this->on('allow_registration'), 404);
        $request->merge(['phone' => SmsService::normalize((string) $request->phone)]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'shop_name' => 'required|string|max:150',
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', 'unique:users,phone'],
            'email' => 'nullable|email|max:150|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'business_type' => 'nullable|string|max:100',
        ], ['phone.regex' => __('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন।'), 'phone.unique' => __('এই নম্বরে আগেই অ্যাকাউন্ট আছে।')]);
        if ($this->on('register_otp')) {
            if ($err = $this->otp->send($data['phone'], 'register')) {
                return back()->withInput()->with('error', $err);
            }
            session(['pending_register' => encrypt($data)]);

            return redirect()->route('register.verify');
        }

        return $this->createAccount($request, $data);
    }

    public function showVerify()
    {
        abort_unless(session('pending_register'), 404);

        return view('auth.verify', ['phone' => decrypt(session('pending_register'))['phone']]);
    }

    public function verify(Request $request)
    {
        $pending = session('pending_register');
        abort_unless($pending, 404);
        $data = decrypt($pending);
        if ($request->has('resend')) {
            $err = $this->otp->send($data['phone'], 'register');

            return back()->with($err ? 'error' : 'success', $err ?: __('নতুন কোড পাঠানো হয়েছে।'));
        }
        $request->validate(['code' => 'required|string|max:10']);
        if (! $this->otp->verify($data['phone'], 'register', $request->code)) {
            return back()->with('error', __('কোড ভুল বা মেয়াদ শেষ।'));
        }
        session()->forget('pending_register');
        $data['phone_verified'] = true;

        return $this->createAccount($request, $data);
    }

    protected function createAccount(Request $request, array $data)
    {
        if (User::where('phone', $data['phone'])->exists()) {
            return redirect()->route('login')->with('error', __('এই নম্বরে আগেই অ্যাকাউন্ট আছে।'));
        }
        $user = DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null,
                'password' => $data['password'], 'phone_verified_at' => ! empty($data['phone_verified']) ? now() : null]);
            app(ShopService::class)->create($user, ['name' => $data['shop_name'], 'slug' => $data['shop_name'],
                'business_type' => $data['business_type'] ?? null]);

            return $user;
        });
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('স্বাগতম! আপনার দোকান তৈরি হয়েছে।'));
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        if ($request->filled('code')) {
            $data = $request->validate(['code' => 'required', 'password' => 'required|string|min:6|confirmed']);
            $phone = session('reset_phone');
            if (! $phone || ! $this->otp->verify($phone, 'reset', $data['code'])) {
                return back()->with('error', __('কোড ভুল বা মেয়াদ শেষ।'));
            }
            User::where(str_contains($phone, '@') ? 'email' : 'phone', $phone)->update(['password' => bcrypt($data['password'])]);
            session()->forget('reset_phone');

            return redirect()->route('login')->with('success', __('পাসওয়ার্ড বদলানো হয়েছে, এখন লগইন করুন।'));
        }
        $input = trim((string) $request->validate(['phone' => 'required|string|max:150'])['phone']);
        if (str_contains($input, '@')) {
            abort_unless($this->on('login_email'), 403);
            $phone = strtolower($input);
            if (User::where('email', $phone)->exists() && ($err = $this->otp->sendEmail($phone, 'reset'))) {
                return back()->with('error', $err);
            }
        } else {
            $phone = SmsService::normalize($input);
            if (User::where('phone', $phone)->exists() && ($err = $this->otp->send($phone, 'reset'))) {
                return back()->with('error', $err);
            }
        }
        session(['reset_phone' => $phone]);

        return back()->with('success', __('অ্যাকাউন্ট থাকলে কোড পাঠানো হয়েছে।'));
    }
}
