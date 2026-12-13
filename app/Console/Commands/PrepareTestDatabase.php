<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use PDO;

class PrepareTestDatabase extends Command
{
    protected $signature='homestay:test-prepare';
    protected $description='Prepare only the isolated local test database ltw06_test';
    public function handle(): int
    {
        $d=config('database.connections.mysql');
        if(!$this->laravel->environment('testing')||config('database.default')!=='mysql'||$d['database']!=='ltw06_test'||!in_array($d['host'],['127.0.0.1','localhost'],true)||!empty($d['url'])||!empty($d['unix_socket'])||!empty($d['read'])||!empty($d['write'])){
            $this->error('Refusing: use APP_ENV=testing and local database ltw06_test.');return self::FAILURE;
        }
        $pdo=new PDO('mysql:host='.$d['host'].';port='.(int)$d['port'],$d['username'],$d['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE DATABASE IF NOT EXISTS ltw06_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $this->info('Prepared ltw06_test only. No production or demo data changed.');return self::SUCCESS;
    }
}
