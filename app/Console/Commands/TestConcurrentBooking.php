<?php

namespace App\Console\Commands;

use App\Models\ChiTietDatPhong;
use App\Models\DatPhong;
use App\Models\LoaiPhong;
use App\Models\Phong;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

/** Real two-process race against the production BookingService; only isolated local MySQL. */
class TestConcurrentBooking extends Command
{
    protected $signature = 'homestay:test-concurrency {--worker} {--room=} {--user=} {--arrival=} {--departure=}';
    protected $description = 'Run two concurrent booking transactions on local ltw06_test only';

    public function handle(): int
    {
        $cfg = config('database.connections.mysql');
        if (!$this->laravel->environment('testing') || config('database.default') !== 'mysql'
            || ($cfg['database'] ?? '') !== 'ltw06_test' || !in_array($cfg['host'] ?? '', ['127.0.0.1','localhost'], true)
            || !empty($cfg['url']) || !empty($cfg['unix_socket']) || !empty($cfg['read']) || !empty($cfg['write'])) {
            $this->error('REFUSED: testing environment and local ltw06_test required.');
            return self::FAILURE;
        }
        if (!extension_loaded('pdo_mysql')) {
            $this->error('NOT RUN: PHP pdo_mysql is missing. Run on Laragon with MySQL enabled.');
            return self::FAILURE;
        }
        if (!function_exists('proc_open')) {
            $this->error('NOT RUN: proc_open is disabled. Two independent PHP processes are required.');
            return self::FAILURE;
        }
        if ((string) DB::selectOne('SELECT DATABASE() AS db')->db !== 'ltw06_test') {
            $this->error('REFUSED: actual database is not ltw06_test.');
            return self::FAILURE;
        }
        if ($this->option('worker')) return $this->worker();
        $engine = DB::selectOne("SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='phong'");
        if (!$engine || strcasecmp((string) $engine->engine, 'InnoDB') !== 0) {
            $this->error('NOT RUN: run migrations first; phong must use InnoDB.');
            return self::FAILURE;
        }
        $key = strtoupper(Str::random(10));
        $room = null; $type = null; $users = []; $processes = [];
        $arrival = now()->addDays(40)->toDateString();
        $departure = now()->addDays(42)->toDateString();
        $passed = false;
        try {
            // Commit fixtures before either worker connects. Never run migrate:fresh or truncate.
            DB::transaction(function () use (&$room, &$type, &$users, $key) {
                $type = LoaiPhong::create(['slug'=>'race-'.strtolower($key), 'ten'=>'Concurrency test '.$key]);
                $room = Phong::create(['loai_phong_id'=>$type->id, 'ma_phong'=>'RACE'.$key,
                    'ten_phong'=>'Concurrency test '.$key, 'khu_vuc'=>'Đà Nẵng', 'dia_chi'=>'Isolated test fixture',
                    'so_khach_toi_da'=>2, 'gia_co_ban'=>500000, 'he_so_cuoi_tuan'=>1.0, 'dang_mo_ban'=>true]);
                foreach (['A','B'] as $label) {
                    $users[] = User::create(['ho_ten'=>'Test guest '.$label, 'email'=>strtolower($key.$label).'@test.local', 'password'=>Str::random(24)]);
                }
            });
            $this->info('Database: ltw06_test (InnoDB). No real booking or payment.');
            $this->line('Room: '.$room->ma_phong.' | '.$arrival.' -> '.$departure.' | two distinct guests');
            // A third connection holds the room row until both workers have started.
            DB::beginTransaction();
            Phong::whereKey($room->id)->lockForUpdate()->firstOrFail();
            foreach ($users as $u) {
                $p = new Process([PHP_BINARY, base_path('artisan'), 'homestay:test-concurrency', '--env=testing', '--worker',
                    '--room='.$room->id, '--user='.$u->id, '--arrival='.$arrival, '--departure='.$departure], base_path());
                $p->setTimeout(45);
                $p->start();
                $processes[] = $p;
            }
            $limit = microtime(true)+20;
            do {
                foreach ($processes as $p) {
                    if (!$p->isRunning()) throw new RuntimeException('Worker exited before lock release: '.$p->getOutput().' '.$p->getErrorOutput());
                }
                $ready = count(array_filter($processes, fn($p)=>str_contains($p->getOutput(), 'READY '))) === 2;
                if (!$ready) usleep(25000);
            } while (!$ready && microtime(true)<$limit);
            if (!$ready) throw new RuntimeException('Workers did not reach start barrier.');
            // Both calls are in flight while parent still holds the same row lock.
            usleep(500000);
            foreach ($processes as $p) {
                if (!$p->isRunning() || str_contains($p->getOutput(), 'RESULT ')) throw new RuntimeException('Worker completed despite held room lock.');
            }
            $this->line('Both independent PHP workers ready; neither completed while room row was locked.');
            DB::commit();
            $outcomes = []; $connections = [];
            foreach ($processes as $index=>$p) {
                $p->wait();
                if (!$p->isSuccessful() || !preg_match('/^RESULT (\{.*\})\r?$/m', $p->getOutput(), $m)) {
                    throw new RuntimeException('Worker failed: '.$p->getOutput().' '.$p->getErrorOutput());
                }
                $result = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
                $outcomes[] = $result['status'];
                $connections[] = $result['connection'];
                $this->line('Guest '.($index === 0 ? 'A':'B').': '.$result['status'].' | MySQL connection '.$result['connection'].' | '.round($result['elapsed_ms']).' ms'.(isset($result['order'])?' | '.$result['order']:''));
            }
            sort($outcomes);
            $active = ChiTietDatPhong::where('phong_id',$room->id)
                ->where('ngay_nhan','<',$departure)->where('ngay_tra','>',$arrival)
                ->whereHas('datPhong',fn($q)=>$q->whereIn('trang_thai',DatPhong::TRANG_THAI_HIEU_LUC))->count();
            $total = ChiTietDatPhong::where('phong_id',$room->id)->count();
            $this->line('Active overlapping booking rows: '.$active.' | all booking rows: '.$total);
            $passed = $outcomes === ['conflict','created'] && count(array_unique($connections))===2 && $active===1 && $total===1;
        } catch (\Throwable $e) {
            $this->error('NOT PASSED: '.$e->getMessage());
        } finally {
            if (DB::transactionLevel()>0) DB::rollBack();
            foreach ($processes as $p) if ($p->isRunning()) $p->stop(2);
            // Remove only rows generated by this test, not existing test or demo data.
            DB::transaction(function () use ($room,$type,$users) {
                if ($room) {
                    $ids = ChiTietDatPhong::where('phong_id',$room->id)->pluck('dat_phong_id');
                    DatPhong::whereIn('id',$ids)->delete();
                    $room->delete();
                }
                foreach ($users as $u) $u->delete();
                if ($type) $type->delete();
            });
        }
        $this->line('Test fixture cleanup completed.');
        if ($passed) $this->info('PASS: exactly one booking succeeded, the other was rejected as overlapping.');
        else $this->error('FAIL / NOT RUN: no verified concurrency pass.');
        return $passed ? self::SUCCESS : self::FAILURE;
    }

    private function worker(): int
    {
        $connection = (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id;
        // Force real independent DB connections before printing the start signal.
        fwrite(STDOUT, 'READY '.$connection.PHP_EOL); fflush(STDOUT);
        $start = microtime(true);
        $result = ['connection'=>$connection];
        try {
            $don = app(BookingService::class)->taoDonDatPhong((int)$this->option('user'),[
                'phong_id'=>(int)$this->option('room'),'ngay_nhan'=>(string)$this->option('arrival'),
                'ngay_tra'=>(string)$this->option('departure'),'so_khach'=>2,'ten_khach'=>'Race test',
                'sdt_khach'=>'0905123456','phuong_thuc_coc'=>'tai_quay',
            ]);
            $result += ['status'=>'created','order'=>$don->ma_don];
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== 'Phòng đã có khách đặt trong khoảng ngày bạn chọn.') throw $e;
            $result += ['status'=>'conflict'];
        }
        $result['elapsed_ms']=(microtime(true)-$start)*1000;
        fwrite(STDOUT,'RESULT '.json_encode($result,JSON_THROW_ON_ERROR).PHP_EOL); fflush(STDOUT);
        return self::SUCCESS;
    }
}
