<?php

declare(strict_types=1);

// This entry point exists only for a new cPanel installation. The setup key lives outside public/.
ini_set('display_errors', '0');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$appRoot = dirname(__DIR__);
$keyPath = $appRoot.'/.hivad-install-key';
$statePath = $appRoot.'/.hivad-install-state';
$envPath = $appRoot.'/.env';
$https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
$key = is_file($keyPath) && !is_link($keyPath) ? @fopen($keyPath, 'rb') : false;
if (!$https || !$key || !flock($key, LOCK_EX | LOCK_NB) || !is_file($keyPath)) {
    http_response_code(404);
    exit;
}
$secret = trim((string) stream_get_contents($key, 256));
if (strlen($secret) < 32 || is_link($statePath) || is_link($envPath)) {
    http_response_code(404);
    exit;
}

final class InstallerInputException extends RuntimeException {}

function installInput(string $key, int $max = 200): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || strlen($value) > $max || preg_match('/[\x00-\x1f\x7f]/', $value)) {
        throw new InstallerInputException('مقدار یکی از فیلدهای فرم معتبر نیست.');
    }
    return $value;
}

function installHttpsUrl(string $value, bool $site = false): string
{
    $parts = parse_url($value);
    if (!filter_var($value, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
        || ($site && (isset($parts['query']) || !in_array($parts['path'] ?? '', ['', '/'], true)))) {
        throw new InstallerInputException('نشانی‌ها باید با https:// شروع شوند. برای نشانی سایت فقط دامنه را وارد کنید.');
    }
    return $value;
}

function installWritePrivate(string $path, string $contents): void
{
    $oldMask = umask(0077);
    try {
        $file = @fopen($path, 'xb');
        if (!$file) {
            throw new RuntimeException('Could not create the private installation file.');
        }
        try {
            $written = fwrite($file, $contents);
        } finally {
            fclose($file);
        }
        if ($written !== strlen($contents)) {
            unlink($path);
            throw new RuntimeException('Could not finish writing the installation file.');
        }
    } finally {
        umask($oldMask);
    }
}

$existing = is_file($envPath);
$expected = is_file($statePath) ? trim((string) file_get_contents($statePath)) : '';
if ($existing && ($expected === '' || !hash_equals($expected, (string) hash_file('sha256', $envPath)))) {
    http_response_code(404);
    exit;
}
$message = '';
$installed = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        if (!hash_equals($secret, installInput('install_key', 255))) {
            http_response_code(403);
            throw new InstallerInputException('کلید نصب معتبر نیست.');
        }
        if (PHP_VERSION_ID < 80300 || !extension_loaded('pdo_mysql') || !is_file($appRoot.'/vendor/autoload.php')) {
            throw new InstallerInputException('برای نصب، PHP ۸٫۳ یا بالاتر، افزونهٔ MySQL و بستهٔ کامل برنامه لازم است.');
        }
        if (is_file($appRoot.'/bootstrap/cache/config.php')) {
            throw new InstallerInputException('این بسته باید در پوشهٔ تازه و بدون کش تنظیمات استخراج شود.');
        }
        require $appRoot.'/vendor/autoload.php';

        if (!$existing) {
            $site = installHttpsUrl(installInput('site'), true);
            $endpoint = installHttpsUrl(installInput('sms_endpoint', 1000));
            $smsToken = installInput('sms_token', 1000);
            $db = installInput('db', 64);
            $dbUser = installInput('db_user', 64);
            $dbPassword = installInput('db_password');
            $dbHost = installInput('db_host', 253);
            $admin = trim(installInput('admin', 20));
            $members = $names = [];
            for ($i = 1; $i <= 5; $i++) {
                $members[] = trim(installInput('mobile_'.$i, 20));
                $names[] = trim(installInput('name_'.$i, 120));
            }
            $mobiles = [$admin, ...$members];
            if (!preg_match('/\A[a-zA-Z0-9_]+\z/', $db) || !preg_match('/\A[a-zA-Z0-9_]+\z/', $dbUser)
                || !preg_match('/\A[a-zA-Z0-9.-]+\z/', $dbHost) || $dbPassword === '' || $smsToken === '') {
                throw new InstallerInputException('مشخصات کامل دیتابیس و توکن پیامک را وارد کنید.');
            }
            if (count(array_unique($mobiles)) !== 6 || array_filter($mobiles, fn ($number) => !preg_match('/\A09[0-9]{9}\z/', $number))
                || array_filter($names, fn ($name) => $name === '' || str_contains($name, '|') || !preg_match('//u', $name))) {
                throw new InstallerInputException('شمارهٔ مدیر و پنج شمارهٔ متفاوت با ارقام انگلیسی و نام هر عضو لازم است.');
            }

            try {
                $connection = new PDO('mysql:host='.$dbHost.';dbname='.$db.';charset=utf8mb4', $dbUser, $dbPassword, [PDO::ATTR_TIMEOUT=>5]);
                if ($connection->query('SHOW TABLES')->fetchColumn() !== false) {
                    throw new InstallerInputException('برای نصب اولیه یک دیتابیس خالی بسازید.');
                }
            } catch (PDOException) {
                throw new InstallerInputException('اتصال به دیتابیس برقرار نشد. نام دیتابیس، کاربر و رمز را بررسی کنید.');
            }
            unset($connection);

            $env = [
                'APP_NAME'=>'HIVAD PLAY', 'APP_ENV'=>'staging', 'APP_KEY'=>'base64:'.base64_encode(random_bytes(32)),
                'APP_DEBUG'=>'false', 'APP_URL'=>rtrim($site, '/'), 'APP_TIMEZONE'=>'Asia/Tehran', 'APP_LOCALE'=>'fa',
                'DB_CONNECTION'=>'mysql', 'DB_HOST'=>$dbHost, 'DB_PORT'=>'3306', 'DB_DATABASE'=>$db,
                'DB_USERNAME'=>$dbUser, 'DB_PASSWORD'=>$dbPassword, 'SESSION_DRIVER'=>'file', 'SESSION_SECURE_COOKIE'=>'true',
                'CACHE_STORE'=>'file', 'QUEUE_CONNECTION'=>'sync', 'BROADCAST_CONNECTION'=>'null',
                'HIVAD_DEMO_MODE'=>'true', 'HIVAD_TEAM_PILOT'=>'true', 'HIVAD_PILOT_ADMIN'=>$admin,
                'HIVAD_PILOT_MEMBERS'=>implode(',', $members), 'HIVAD_PILOT_MEMBER_NAMES'=>implode('|', $names),
                'HIVAD_OTP_DRIVER'=>'webhook', 'HIVAD_SMS_ENDPOINT'=>$endpoint, 'HIVAD_SMS_TOKEN'=>$smsToken,
                'HIVAD_RELEASE_ENABLED'=>'false', 'HIVAD_CONSULTATION_ENABLED'=>'false',
            ];
            $contents = '';
            foreach ($env as $name => $value) {
                $contents .= $name.'="'.strtr($value, ['\\'=>'\\\\', '"'=>'\\"', '$'=>'\\$']).'"'."\n";
            }
            if (Dotenv\Dotenv::parse($contents) !== $env) {
                throw new InstallerInputException('یکی از مقادیر با قالب فایل تنظیمات سازگار نیست.');
            }

            // Keep the fingerprint so a failed migration can be retried without replacing the key or credentials.
            if (is_file($statePath)) {
                unlink($statePath);
            }
            installWritePrivate($statePath, hash('sha256', $contents));
            installWritePrivate($envPath, $contents);
            $existing = true;
        }

        $app = require $appRoot.'/bootstrap/app.php';
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();
        // Server-level environment variables must not redirect setup to a different database.
        $configured = Dotenv\Dotenv::parse((string) file_get_contents($envPath));
        $database = config('database.connections.mysql');
        if (config('database.default') !== 'mysql' || !empty($database['url']) || !empty($database['unix_socket'])
            || $database['database'] !== $configured['DB_DATABASE'] || $database['host'] !== $configured['DB_HOST']
            || $database['username'] !== $configured['DB_USERNAME'] || $database['password'] !== $configured['DB_PASSWORD']
            || (string) $database['port'] !== '3306' || config('app.key') !== $configured['APP_KEY']) {
            throw new RuntimeException('The effective database configuration does not match the installer.');
        }
        if ($kernel->call('hivad:prepare-team-pilot', ['--no-interaction'=>true]) !== 0) {
            throw new RuntimeException('Application setup failed.');
        }
        $disabled = @unlink($keyPath);
        $stateCleared = @unlink($statePath);
        if (!$disabled && !$stateCleared) {
            throw new RuntimeException('Could not disable the installer.');
        }
        $installed = true;
    } catch (InstallerInputException $exception) {
        $message = $exception->getMessage();
    } catch (Throwable) {
        http_response_code(500);
        $message = 'نصب کامل نشد. دسترسی نوشتن پوشه‌ها و لاگ برنامه را بررسی کنید و دوباره تلاش کنید.';
    }
}

function installEscape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>نصب هیواد پلی</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#11141a;color:#f1eee5;font:16px/1.65 Tahoma,sans-serif}main{max-width:760px;margin:32px auto;padding:20px}form{display:grid;gap:14px}fieldset{border:1px solid #444750;border-radius:12px;padding:14px;min-width:0}legend{color:#ffd477;padding:0 6px}.row{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:10px}label{display:grid;gap:4px;margin-block:5px}input{width:100%;padding:10px;border:1px solid #5b5e66;background:#1f242d;color:inherit;border-radius:8px;font:inherit}button{padding:10px 20px;font:inherit;font-weight:bold;background:#ffd477;color:#18140b;border:0;border-radius:8px;cursor:pointer}a{color:#ffd477}.error{padding:12px;border:1px solid #da7777;border-radius:8px;color:#ffcccc}
</style>
<main>
<h1>نصب هیواد پلی</h1>
<?php if ($installed): ?>
<p>نصب کامل شد. مدیر و پنج عضو می‌توانند با پیامک وارد شوند.</p>
<a href="/login">ورود به هیواد پلی</a>
<?php else: ?>
<?php if ($message !== ''): ?><p class="error" role="alert"><?= installEscape($message) ?></p><?php endif; ?>
<form method="post" autocomplete="off">
<label>کلید نصب <input name="install_key" type="password" dir="ltr" required></label>
<?php if (!$existing): ?>
<fieldset><legend>سایت و دیتابیس جدید</legend><div class="row">
<label>نشانی HTTPS سایت <input name="site" type="url" dir="ltr" value="https://play.hivad-studio.ir" required></label>
<label>میزبان MySQL <input name="db_host" dir="ltr" value="localhost" required></label>
<label>نام دیتابیس <input name="db" dir="ltr" required></label>
<label>کاربر دیتابیس <input name="db_user" dir="ltr" required></label>
<label>رمز دیتابیس <input name="db_password" type="password" dir="ltr" required></label>
</div></fieldset>
<fieldset><legend>ورود پیامکی</legend><div class="row">
<label>نشانی HTTPS وب‌هوک پیامک <input name="sms_endpoint" type="url" dir="ltr" required></label>
<label>توکن سرویس پیامک <input name="sms_token" type="password" dir="ltr" required></label>
<label>شمارهٔ مدیر <input name="admin" type="tel" dir="ltr" pattern="09[0-9]{9}" required></label>
</div></fieldset>
<fieldset><legend>پنج عضو اول</legend>
<?php for ($i = 1; $i <= 5; $i++): ?><div class="row">
<label>نام عضو <?= $i ?> <input name="name_<?= $i ?>" required></label>
<label>شمارهٔ عضو <?= $i ?> <input name="mobile_<?= $i ?>" type="tel" dir="ltr" pattern="09[0-9]{9}" required></label>
</div><?php endfor; ?>
</fieldset>
<?php endif; ?>
<button type="submit"><?= $existing ? 'ادامهٔ نصب' : 'نصب برنامه' ?></button>
</form>
<?php endif; ?>
</main>
</html>
