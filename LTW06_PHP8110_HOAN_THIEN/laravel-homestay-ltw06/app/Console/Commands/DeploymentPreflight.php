<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Local configuration check only; does not contact a bank or claim external deployment. */
class DeploymentPreflight extends Command
{
    protected $signature='homestay:preflight {--production : Require public HTTPS production configuration}';
    protected $description='Check runtime, database schema and payment configuration without exposing secrets';
    public function handle(): int
    {
        $failed=0;
        $check=function(string $name,bool $ok,bool $required=true)use(&$failed){$this->line(($ok?'[OK] ':($required?'[FAIL] ':'[TODO] ')).$name);if(!$ok&&$required)$failed++;};
        $check('PHP >= 8.1.10',version_compare(PHP_VERSION,'8.1.10','>='));
        foreach(['pdo_mysql','mbstring','openssl','fileinfo','dom','phar'] as $ext)$check('PHP extension '.$ext,extension_loaded($ext));
        $check('APP_KEY configured',filled(config('app.key')));
        $production=(bool)$this->option('production');
        try{DB::select('SELECT 1');$check('Database reachable',true);$check('New schema exists',Schema::hasTable('nhat_ky_quan_tri')&&Schema::hasColumn('danh_gia','dang_hien_thi')&&Schema::hasColumn('yeu_cau_ho_tro','khach_doc_den_id'));}catch(\Throwable $e){$check('Database reachable',false);}
        $merchant = trim((string) config('homestay.vnpay.tmn_code'));
        $secret = trim((string) config('homestay.vnpay.hash_secret'));
        $check('VNPay Sandbox merchant credentials configured (not placeholders)',
            preg_match('/^[A-Za-z0-9]{8}$/D', $merchant) === 1 && $secret !== '' && !str_contains($secret, '<') && !str_contains($secret, '>'), $production);
        $check('VNPay endpoint is the official Sandbox endpoint',
            in_array(config('homestay.vnpay.url'), \App\Services\VnPaySandboxService::SANDBOX_URLS, true), $production);
        $appUrl = rtrim((string) config('app.url'), '/');
        $check('VNPay return URL matches HTTPS application URL', str_starts_with($appUrl, 'https://') && config('homestay.vnpay.return_url') === $appUrl.'/thanh-toan/vnpay-return', $production);
        $check('Course submission: manual recipient QR disabled', !(config('homestay.momo_qr.enabled') && \App\Support\MomoQr::manualAllowed()) && blank(config('homestay.vietqr.account_no')), $production);
        if (\App\Support\MomoQr::available() && app()->environment('production')) {
            $this->warn('MoMo is a real, manually reconciled transfer, not a payment gateway Sandbox. Disable for course submission.');
        }
        $check('Production app environment',app()->environment('production'),$production);
        $check('APP_DEBUG disabled',!config('app.debug'),$production);
        $host = parse_url($appUrl, PHP_URL_HOST);
        $check('APP_URL has a non-local HTTPS host', str_starts_with($appUrl,'https://') && is_string($host) && !in_array($host,['localhost','127.0.0.1','::1'],true) && !str_contains($host,'<') && !str_contains($host,'>'),$production);
        $check('Secure session cookie',config('session.secure')===true,$production);
        $check('Database account is not root',config('database.connections.mysql.username')!=='root',$production);
        if($production && app()->environment('production')){
            try{$check('Default demo passwords changed or accounts disabled',!\App\Models\User::where('dang_hoat_dong',true)->whereIn('email',['chunha@homestay.test','letan@homestay.test','khach1@homestay.test','khach2@homestay.test'])->get()->contains(fn($u)=>\Illuminate\Support\Facades\Hash::check('MatKhau@123',$u->password)));}catch(\Throwable $e){$check('Demo account security could not be verified',false);}
        }
        $this->line('Preflight only: public reachability, real Sandbox IPN, Lighthouse and browser flows still require actual verification.');
        return $failed?self::FAILURE:self::SUCCESS;
    }
}
