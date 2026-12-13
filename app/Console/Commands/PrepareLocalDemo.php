<?php

namespace App\Console\Commands;

use App\Models\Phong;
use App\Models\User;
use Database\Seeders\HomestaySeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class PrepareLocalDemo extends Command
{
    protected $signature = 'homestay:demo-local';

    protected $description = 'Chuẩn bị cơ sở dữ liệu và tài khoản mẫu trên máy cá nhân';

    public function handle(): int
    {
        if (!$this->laravel->environment('local')) {
            $this->error('Lệnh này chỉ chạy với APP_ENV=local.');

            return self::FAILURE;
        }

        if (blank(config('app.key')) && $this->call('key:generate') !== self::SUCCESS) {
            return self::FAILURE;
        }

        $database = config('database.connections.mysql');
        if (config('database.default') === 'mysql'
            && $database['database'] === 'ltw06_homestay_php81'
            && $database['host'] === '127.0.0.1'
        ) {
            $connection = new PDO(
                'mysql:host=127.0.0.1;port=' . (int) $database['port'],
                $database['username'],
                $database['password'],
            );
            $connection->exec(
                'CREATE DATABASE IF NOT EXISTS ltw06_homestay_php81 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
            );
        }

        if ($this->call('migrate') !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (config('database.default') === 'mysql' && $database['database'] === 'ltw06_homestay_php81') {
            DB::transaction(function () {
                if (!User::exists() && !Phong::exists()) {
                    (new HomestaySeeder)->run();
                    $this->info('Đã tạo 32 phòng và 4 tài khoản mẫu.');
                }
            });
        }

        return self::SUCCESS;
    }
}
