<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/** Web installer for cPanel hosting without Terminal access: /install */
class InstallController extends Controller
{
    public function requirements(): array
    {
        $checks = ['PHP >= 8.3' => version_compare(PHP_VERSION, '8.3.0', '>=')];
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'curl', 'gd', 'zip', 'bcmath', 'intl'] as $ext) {
            $checks['PHP extension: '.$ext] = extension_loaded($ext);
        }
        foreach (['storage', 'storage/framework', 'storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache', 'public/uploads'] as $p) {
            $checks['Writable: '.$p] = is_dir(base_path($p)) && is_writable(base_path($p));
        }
        $checks['Writable: .env'] = is_writable(base_path('.env')) || (! file_exists(base_path('.env')) && is_writable(base_path()));

        return $checks;
    }

    public function index(Request $request)
    {
        abort_if(file_exists(storage_path('installed')), 404);

        return view('install.index', ['checks' => $this->requirements(), 'url' => $request->getSchemeAndHttpHost().rtrim(str_replace('/index.php', '', $request->getBaseUrl()), '/')]);
    }

    public function install(Request $request)
    {
        abort_if(file_exists(storage_path('installed')), 404);
        $data = $request->validate([
            'app_url' => 'required|url',
            'db_host' => 'required|string',
            'db_port' => 'required|integer',
            'db_database' => 'required|string',
            'db_username' => 'required|string',
            'db_password' => 'nullable|string',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email',
            'admin_phone' => 'required|string|max:20',
            'admin_password' => 'required|string|min:8|confirmed',
            'demo' => 'nullable|boolean',
        ]);
        if (in_array(false, $this->requirements(), true)) {
            return back()->withInput()->with('error', 'আগে সার্ভারের রিকোয়ারমেন্ট ঠিক করুন।');
        }
        try {
            $pdo = new \PDO("mysql:host={$data['db_host']};port={$data['db_port']};dbname={$data['db_database']};charset=utf8mb4", $data['db_username'], $data['db_password'] ?? '');
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'ডাটাবেসে সংযোগ হয়নি: '.$e->getMessage());
        }

        $this->writeEnv([
            'APP_NAME' => 'দোকান হিসাব', 'APP_URL' => rtrim($data['app_url'], '/'), 'APP_ENV' => 'production', 'APP_DEBUG' => 'false',
            'APP_TIMEZONE' => 'Asia/Dhaka', 'APP_LOCALE' => 'bn',
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => $data['db_host'], 'DB_PORT' => $data['db_port'],
            'DB_DATABASE' => $data['db_database'], 'DB_USERNAME' => $data['db_username'], 'DB_PASSWORD' => $data['db_password'] ?? '',
            'SESSION_DRIVER' => 'file', 'QUEUE_CONNECTION' => 'database', 'CACHE_STORE' => 'file',
        ]);
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $data['db_host'], 'database.connections.mysql.port' => $data['db_port'],
            'database.connections.mysql.database' => $data['db_database'], 'database.connections.mysql.username' => $data['db_username'],
            'database.connections.mysql.password' => $data['db_password'] ?? '',
        ]);
        DB::purge('mysql');

        @set_time_limit(600);
        try {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--class' => \Database\Seeders\PlatformSeeder::class, '--force' => true]);
            User::updateOrCreate(['email' => $data['admin_email']], [
                'name' => $data['admin_name'], 'phone' => \App\Services\Sms\SmsService::normalize($data['admin_phone']),
                'is_super_admin' => true, 'password' => $data['admin_password'], 'is_active' => true,
            ]);
            \App\Support\Settings::set(['cron_token' => \Illuminate\Support\Str::random(32)]);
            if ($request->boolean('demo')) {
                Artisan::call('db:seed', ['--class' => \Database\Seeders\DemoSeeder::class, '--force' => true]);
            }
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'ইনস্টল ব্যর্থ: '.$e->getMessage());
        }
        file_put_contents(storage_path('installed'), now()->toDateTimeString());
        try {
            Artisan::call('config:clear');
            Artisan::call('view:clear');
        } catch (\Throwable $e) {
        }

        return view('install.done', ['demo' => $request->boolean('demo'), 'url' => rtrim($data['app_url'], '/')]);
    }

    protected function writeEnv(array $values): void
    {
        $path = base_path('.env');
        if (! file_exists($path)) {
            copy(base_path('.env.example'), $path);
        }
        $env = file_get_contents($path);
        if (! preg_match('/^APP_KEY=base64:.+$/m', $env)) {
            $values['APP_KEY'] = 'base64:'.base64_encode(random_bytes(32));
        }
        foreach ($values as $k => $v) {
            $v = (string) $v;
            $quoted = preg_match('/[\s#"\'$\\\\]/', $v) ? '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $v).'"' : $v;
            if (preg_match("/^#?\s*{$k}=.*$/m", $env)) {
                $env = preg_replace("/^#?\s*{$k}=.*$/m", $k.'='.str_replace(['\\', '$'], ['\\\\', '\$'], $quoted), $env, 1);
            } else {
                $env .= "\n{$k}={$quoted}";
            }
        }
        file_put_contents($path, $env);
    }
}
