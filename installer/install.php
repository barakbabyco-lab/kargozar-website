<?php
declare(strict_types=1);

$base = __DIR__;
$appPath = $base . '/app';
$lockPath = $appPath . '/storage/app/kargozar-installed.lock';
$errors = [];
$done = is_file($lockPath);

function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function csrf_token_value(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['kargozar_install_csrf'])) $_SESSION['kargozar_install_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['kargozar_install_csrf'];
}
function env_value(string $v): string { return '"'.str_replace(["\\", '"', "\n", "\r"], ["\\\\", '\\"', '\\n', ''], $v).'"'; }

if (!$done && $_SERVER['REQUEST_METHOD'] === 'POST') {
    session_start();
    if (!hash_equals($_SESSION['kargozar_install_csrf'] ?? '', (string)($_POST['_token'] ?? ''))) {
        $errors[] = 'درخواست معتبر نیست؛ صفحه را تازه‌سازی کنید.';
    }
    $required = ['db_host','db_name','db_user','db_pass','app_url','admin_name','admin_email','admin_password'];
    foreach ($required as $key) if (trim((string)($_POST[$key] ?? '')) === '') $errors[] = 'تکمیل همه فیلدهای ضروری الزامی است.';
    $host = trim((string)($_POST['db_host'] ?? ''));
    $db = trim((string)($_POST['db_name'] ?? ''));
    $user = trim((string)($_POST['db_user'] ?? ''));
    $pass = (string)($_POST['db_pass'] ?? '');
    $url = rtrim(trim((string)($_POST['app_url'] ?? '')), '/');
    $name = trim((string)($_POST['admin_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['admin_email'] ?? '')));
    $mobile = trim((string)($_POST['admin_mobile'] ?? ''));
    $adminPass = (string)($_POST['admin_password'] ?? '');
    if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) $errors[] = 'نشانی سایت معتبر نیست.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'ایمیل مدیر معتبر نیست.';
    if ($mobile !== '' && !preg_match('/^09[0-9]{9}$/', $mobile)) $errors[] = 'شماره همراه باید با قالب 09xxxxxxxxx باشد.';
    if (strlen($adminPass) < 12) $errors[] = 'رمز مدیر باید حداقل ۱۲ نویسه باشد.';
    if (!extension_loaded('pdo_mysql') || !extension_loaded('openssl') || !extension_loaded('mbstring') || !extension_loaded('fileinfo')) $errors[] = 'افزونه‌های ضروری PHP (pdo_mysql، openssl، mbstring، fileinfo) فعال نیستند.';
    if (!is_file($appPath.'/vendor/autoload.php') || !is_file($appPath.'/artisan')) $errors[] = 'فایل‌های برنامه کامل استخراج نشده‌اند.';
    if (!$errors) {
        try {
            $pdo = new PDO('mysql:host='.$host.';dbname='.$db.';charset=utf8mb4', $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            if (count($tables) > 0 && !in_array('migrations', $tables, true)) {
                throw new RuntimeException('دیتابیس جدول دارد اما جدول ثبت مهاجرت‌های لاراول در آن وجود ندارد؛ برای جلوگیری از دست‌کاری اطلاعات، نصب متوقف شد.');
            }
            // A previous attempt may have completed some migrations before failing.
            // Resume only when Laravel's own migrations ledger exists; never wipe tables.
            $env = [
                'APP_NAME'=>'کارگزار','APP_ENV'=>'production','APP_KEY'=>'base64:'.base64_encode(random_bytes(32)),'APP_DEBUG'=>'false','APP_URL'=>$url,
                'APP_LOCALE'=>'fa','APP_FALLBACK_LOCALE'=>'en','APP_TIMEZONE'=>'Asia/Tehran',
                'LOG_CHANNEL'=>'stack','LOG_LEVEL'=>'error','DB_CONNECTION'=>'mysql','DB_HOST'=>$host,'DB_PORT'=>'3306',
                'DB_DATABASE'=>$db,'DB_USERNAME'=>$user,'DB_PASSWORD'=>$pass,
                'SESSION_DRIVER'=>'file','SESSION_LIFETIME'=>'120','CACHE_STORE'=>'file','QUEUE_CONNECTION'=>'database',
                'FILESYSTEM_DISK'=>'local','MAIL_MAILER'=>'log','OTP_PROVIDER'=>'disabled','SUPPORT_WEB_SEARCH_ENABLED'=>'false',
            ];
            $contents = '';
            foreach ($env as $k=>$v) $contents .= $k.'='.env_value((string)$v)."\n";
            if (!is_dir($appPath.'/storage/app')) mkdir($appPath.'/storage/app', 0775, true);
            if (!is_dir($appPath.'/bootstrap/cache')) mkdir($appPath.'/bootstrap/cache', 0775, true);
            if (file_put_contents($appPath.'/.env', $contents, LOCK_EX) === false) throw new RuntimeException('ساخت فایل تنظیمات ممکن نشد؛ دسترسی نوشتن پوشه app را بررسی کنید.');
            @chmod($appPath.'/.env', 0600);
            foreach (['storage','bootstrap/cache'] as $dir) {
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appPath.'/'.$dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
                foreach ($it as $item) if ($item->isDir()) @chmod($item->getPathname(),0775); else @chmod($item->getPathname(),0664);
            }
            require $appPath.'/vendor/autoload.php';
            Dotenv\Dotenv::createMutable($appPath)->load();
            $app = require $appPath.'/bootstrap/app.php';
            $app->usePublicPath($base);
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            $status = $kernel->call('migrate', ['--force'=>true, '--no-interaction'=>true]);
            if ($status !== 0) throw new RuntimeException('اجرای migration ناموفق بود. گزارش خطا را در لاگ خصوصی هاست بررسی کنید.');
            $seedStatus = $kernel->call('db:seed', ['--force'=>true, '--no-interaction'=>true]);
            if ($seedStatus !== 0) throw new RuntimeException('آماده‌سازی فهرست خدمات ناموفق بود.');
            $staff = new App\Models\StaffUser();
            $staff->name = $name; $staff->email = $email; $staff->mobile = $mobile !== '' ? $mobile : null;
            $staff->password = $adminPass; $staff->role = 'admin'; $staff->is_active = true; $staff->save();
            file_put_contents($lockPath, "installed ".gmdate('c')."\n", LOCK_EX);
            @chmod($lockPath, 0600);
            $done = true;
        } catch (Throwable $e) {
            $logDir = $appPath.'/storage/logs';
            if (!is_dir($logDir)) @mkdir($logDir, 0775, true);
            @file_put_contents($logDir.'/installer.log', '['.date('c').'] '.$e."\\n".$e->getTraceAsString()."\\n\\n", FILE_APPEND | LOCK_EX);
            $errors[] = ($e instanceof PDOException && !($e instanceof Illuminate\\Database\\QueryException))
                ? 'خطای اتصال دیتابیس: '.$e->getMessage()
                : 'نصب در مرحله اجرای برنامه متوقف شد: '.$e->getMessage().' (جزئیات در app/storage/logs/installer.log ثبت شد.)';
        }
    }
}
$token = csrf_token_value();
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>نصب کارگزار</title>
<style>body{font-family:Tahoma,Arial;background:#f4f4f7;color:#222;margin:0;padding:24px}.wrap{max-width:680px;margin:30px auto;background:#fff;padding:26px;border-radius:14px;box-shadow:0 8px 30px #0001}h1{color:#4B0082;margin-top:0}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}label{display:block;font-size:13px;margin:12px 0 6px}input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #ccc;border-radius:8px;font-size:15px}button{background:#E30613;color:#fff;border:0;border-radius:8px;padding:14px 24px;font-size:16px;margin-top:20px;width:100%}.err{background:#fff0f0;border-right:4px solid #d00;padding:10px;margin:8px 0}.ok{background:#effaf1;padding:16px;border-radius:8px}@media(max-width:560px){.grid{grid-template-columns:1fr}.wrap{margin:0 auto;padding:18px}}</style></head><body><main class="wrap"><h1>راه‌اندازی کارگزار</h1>
<?php if($done): ?><div class="ok"><h2>نصب انجام شد.</h2><p>پنل کارشناسان از نشانی زیر در دسترس است:</p><p><a href="staff/portal/login">ورود به پنل کارگزار</a></p><p>فایل نصب به‌واسطه قفل نصب غیرفعال شده است. این صفحه را ببندید.</p></div>
<?php else: ?><p>مشخصات دیتابیس اختصاصی کارگزار را وارد کنید. اگر نصب قبلی نیمه‌کاره مانده باشد، نصب‌کننده فقط در صورت وجود جدول migrations ادامه می‌دهد و هیچ جدولی را حذف نمی‌کند.</p>
<?php foreach($errors as $error): ?><div class="err"><?=h($error)?></div><?php endforeach; ?>
<form method="post"><input type="hidden" name="_token" value="<?=h($token)?>"><h3>اتصال دیتابیس</h3><div class="grid">
<div><label>Database Host</label><input name="db_host" value="<?=h($_POST['db_host']??'localhost')?>" required></div>
<div><label>Database Name</label><input name="db_name" value="<?=h($_POST['db_name']??'')?>" required></div>
<div><label>Database User</label><input name="db_user" value="<?=h($_POST['db_user']??'')?>" required></div>
<div><label>Database Password</label><input type="password" name="db_pass" required></div>
</div><label>نشانی کامل سایت با https</label><input name="app_url" value="<?=h($_POST['app_url']??'https://kargozarr.ir')?>" required>
<h3>ساخت مدیر اصلی</h3><label>نام مدیر</label><input name="admin_name" value="<?=h($_POST['admin_name']??'')?>" required>
<label>ایمیل مدیر</label><input type="email" name="admin_email" value="<?=h($_POST['admin_email']??'')?>" required>
<label>شماره همراه (اختیاری)</label><input name="admin_mobile" value="<?=h($_POST['admin_mobile']??'')?>">
<label>رمز عبور مدیر (حداقل ۱۲ نویسه)</label><input type="password" name="admin_password" minlength="12" required>
<button type="submit">نصب و راه‌اندازی کارگزار</button></form><?php endif; ?></main></body></html>