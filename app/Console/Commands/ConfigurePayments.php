<?php

namespace App\Console\Commands;

use App\Services\VnPaySandboxService;
use App\Support\MomoQr;
use Illuminate\Console\Command;

/** Change only payment configuration. Never seed or modify the database. */
class ConfigurePayments extends Command
{
    protected $signature = 'homestay:payments {--status : Show configuration status only} {--enable-momo : Explicitly enable real-money MoMo QR} {--sandbox-only : Disable MoMo QR}';
    protected $description = 'Configure VNPay Sandbox and optionally MoMo QR without displaying credentials';

    public function handle(): int
    {
        if ($this->option('status')) {
            $vn = VnPaySandboxService::configured();
            $momo = MomoQr::available();
            $this->line('VNPay Sandbox: '.($vn ? 'READY' : 'NOT CONFIGURED'));
            $this->line('MoMo QR: '.($momo ? 'ENABLED (REAL MONEY)' : 'DISABLED'));
            $this->line('IPN URL: '.rtrim((string) config('app.url'), '/').'/thanh-toan/vnpay-ipn');
            $this->line('Configuration check only; real Sandbox IPN not tested.');
            return $vn ? self::SUCCESS : self::FAILURE;
        }
        if ($this->option('enable-momo') === $this->option('sandbox-only')) {
            $this->error('Use exactly one option: --enable-momo or --sandbox-only.');
            return self::FAILURE;
        }
        $file = base_path('.env');
        if (!is_file($file) || !is_writable($file)) {
            $this->error('Existing writable .env required. Configure the database first.');
            return self::FAILURE;
        }
        $env = file_get_contents($file);
        if ($env === false) return self::FAILURE;
        $url = rtrim((string) config('app.url'), '/');
        $production = app()->environment('production');
        $momo = (bool) $this->option('enable-momo');
        if (!filter_var($url, FILTER_VALIDATE_URL) || ($production && !str_starts_with($url, 'https://'))) {
            $this->error('APP_URL must be a valid URL (HTTPS on hosting).');
            return self::FAILURE;
        }
        if ($momo && (!is_file(MomoQr::path()) || !is_readable(MomoQr::path()))) {
            $this->error('Private MoMo QR file is missing: storage/app/private/momo-qr.webp.');
            return self::FAILURE;
        }
        if ($momo) {
            $this->warn('MoMo transfers REAL money. VNPay is Sandbox only. Keep them separate.');
            $this->warn('Enable only with the QR owner permission. Use unique strong staff passwords.');
            if (!$this->confirm('Enable real-money MoMo QR?', false)) return self::FAILURE;
        }
        $old = (string) config('homestay.vnpay.tmn_code');
        $code = strtoupper(trim((string) $this->ask('VNPay Terminal Code (8 characters)', preg_match('/^[A-Za-z0-9]{8}$/D', $old) ? $old : null)));
        if (!preg_match('/^[A-Z0-9]{8}$/D', $code)) {
            $this->error('Invalid Terminal Code. No changes made.');
            return self::FAILURE;
        }
        $previous = (string) config('homestay.vnpay.hash_secret');
        $canKeep = $old === $code && preg_match('/^[A-Za-z0-9_-]{16,128}$/D', $previous);
        $secret = (string) $this->secret($canKeep ? 'VNPay Secret Key (Enter to keep existing)' : 'VNPay Secret Key (hidden)', false);
        if ($secret === '' && $canKeep) $secret = $previous;
        if (!preg_match('/^[A-Za-z0-9_-]{16,128}$/D', $secret)) {
            $this->error('Invalid Secret Key. No changes made.');
            return self::FAILURE;
        }
        $values = [
            'VNPAY_TMN_CODE' => $code,
            'VNPAY_HASH_SECRET' => $secret,
            'VNPAY_URL' => VnPaySandboxService::SANDBOX_URLS[1],
            'VNPAY_RETURN_URL' => $url.'/thanh-toan/vnpay-return',
            'MOMO_QR_ENABLED' => $momo ? 'true' : 'false',
            'MOMO_QR_ALLOW_PUBLIC' => $production && $momo ? 'true' : 'false',
        ];
        foreach ($values as $key => $value) {
            // Replace all active definitions so an old duplicate cannot override the new value.
            $pattern = '/^'.preg_quote($key, '/').'=[^\r\n]*\r?$/m';
            $line = $key.'='.$value;
            $env = preg_match($pattern, $env) ? preg_replace_callback($pattern, fn () => $line, $env) : rtrim($env)."\n".$line."\n";
        }
        // Write an adjacent private temporary file then rename, not a half-written .env.
        $tmp = tempnam(dirname($file), '.payment-env-');
        if ($tmp === false) return self::FAILURE;
        @chmod($tmp, 0600);
        if (file_put_contents($tmp, $env) === false || !@rename($tmp, $file)) {
            @unlink($tmp);
            $this->error('Cannot save .env. Check write permissions.');
            return self::FAILURE;
        }
        @chmod($file, 0600);
        $this->call('config:clear');
        $this->call('view:clear');
        $this->info('Payment configuration saved. Database unchanged.');
        $this->line('Run php artisan homestay:payments --status to verify.');
        return self::SUCCESS;
    }
}
