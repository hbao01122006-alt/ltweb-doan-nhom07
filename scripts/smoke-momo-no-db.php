<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function checkMomo(bool $ok,string $what): void {
    if(!$ok) throw new RuntimeException('FAIL: '.$what);
    echo 'OK: '.$what.PHP_EOL;
}
use App\Models\DatPhong;
use App\Support\MomoQr;
config(['database.default'=>'mysql','homestay.momo_qr.enabled'=>false]);
checkMomo(is_file(MomoQr::path()),'Original QR file stored outside public directory');
checkMomo(!MomoQr::available(),'Configuration disabled hides QR');
config(['homestay.momo_qr.enabled'=>true]);
checkMomo(MomoQr::available(),'Configuration enabled and QR file available');
$don=new DatPhong(['id'=>1,'nguoi_dung_id'=>10,'ma_don'=>'SMOKE-ONLY','trang_thai'=>'cho_coc','phuong_thuc_coc'=>'momo_qr','tien_coc'=>300000,'created_at'=>now()]);
checkMomo(MomoQr::canShow($don),'Unexpired MoMo deposit can show QR');
$view=app('view')->make('bookings.transfer',['don'=>$don,'soTien'=>300000,'noiDung'=>'COC SMOKE-ONLY','tieuDe'=>'Chuyen khoan dat coc'])->render();
checkMomo(str_contains($view,'/thanh-toan/1/momo-qr') && str_contains($view,'300.000') && str_contains($view,'COC SMOKE-ONLY') && !str_contains($view,'qr-demo.png'),'Rendered MoMo QR partial with exact amount and order reference');
$don->created_at=now()->subHours(1);
checkMomo(!MomoQr::canShow($don),'Expired MoMo deposit cannot show QR');
$don->created_at=now(); $don->trang_thai='da_huy';
checkMomo(!MomoQr::canShow($don),'Canceled booking cannot show QR');
$don->trang_thai='cho_coc'; $don->phuong_thuc_coc='vnpay_qr';
checkMomo(!MomoQr::canShow($don),'VNPay deposit cannot show MoMo QR');
$route=app('router')->getRoutes()->getByName('payment.momo.qr');
checkMomo($route!==null && in_array('auth',$route->gatherMiddleware(),true),'MoMo image route requires authentication');
checkMomo(app(Illuminate\Contracts\Console\Kernel::class)->all()['homestay:test-concurrency'] instanceof App\Console\Commands\TestConcurrentBooking,'Two-process test command registered');
echo "NO DATABASE / NO LIVE PAYMENT: smoke checks only.\n";
