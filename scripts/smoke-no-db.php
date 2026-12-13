<?php
// Local checks independent of MySQL. This is not a substitute for the PHPUnit suite.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function check(bool $ok,string $message): void {
    if(!$ok){fwrite(STDERR,"FAIL: $message\n");exit(1);}echo "OK: $message\n";
}
$config=app('config');
$config->set('database.default','mysql');
$config->set('homestay.vnpay.hash_secret','only-for-smoke-test');
$config->set('homestay.vnpay.tmn_code','TESTCODE');
$route=app('router')->getRoutes();
foreach(['admin.reviews.index','admin.reviews.moderate','admin.audit.index','admin.stats.export','admin.support.notifications','support.notifications'] as $name){
    $r=$route->getByName($name);check($r!==null,'Route '.$name);
    if(str_starts_with($name,'admin.')) check(in_array('role:quan_tri',$r->gatherMiddleware(),true),'Admin role middleware '.$name);
}
$types=['Studio','Bungalow','Biệt thự mini','Phòng Gia đình'];
for($i=1;$i<=32;$i++){
    $room=new App\Models\Phong(['ma_phong'=>sprintf('HS%02d',$i)]);$room->setRelation('loaiPhong',new App\Models\LoaiPhong(['ten'=>$types[($i-1)%4]]));
    $key=$room->panorama_ai;$size=getimagesize(public_path('assets/tour-ai/'.$key.'.jpg'));
    if(!$key||!$size||$size[0]!==2*$size[1])throw new RuntimeException('Invalid panorama mapping '.$i);
    foreach(['view','detail','other'] as $view)if(!is_file(public_path('assets/tour-ai/'.$key.'-'.$view.'.webp')))throw new RuntimeException('Missing view '.$key);
    $room->anh_dai_dien='custom.jpg';if($room->panorama_ai!==null)throw new RuntimeException('Upload override failed');
}
check(true,'All 32 sample room codes map to a 2:1 AI panorama and three derived gallery views; owner upload overrides it');
$sql=App\Models\Phong::withAvg('danhGiasCongKhai as danh_gias_avg_so_sao','so_sao')->toSql();
check(str_contains($sql,'dang_hien_thi')&&str_contains($sql,'danh_gias_avg_so_sao'),'Public review average query filters hidden reviews');
$sql=App\Models\YeuCauHoTro::kemTinMoi(false)->coTinMoi(false)->toSql();
check(str_contains($sql,'khach_doc_den_id')&&str_contains($sql,'tin_moi_count'),'Customer unread query contains per-thread marker');
$sql=App\Models\YeuCauHoTro::kemTinMoi(true)->coTinMoi(true)->toSql();
check(str_contains($sql,'quan_tri_doc_den_id'),'Admin unread query uses separate read marker');
$p=['vnp_TmnCode'=>'TESTCODE','vnp_TxnRef'=>'SMOKE','vnp_Amount'=>100000,'vnp_ResponseCode'=>'00'];ksort($p);
$p['vnp_SecureHash']=hash_hmac('sha512',http_build_query($p,'','&',PHP_QUERY_RFC1738),'only-for-smoke-test');
$v=app(App\Services\VnPaySandboxService::class);
check($v->chuKyHopLe($p),'VNPay local signature verification accepts correct HMAC');$p['vnp_Amount']=200000;
check(!$v->chuKyHopLe($p),'VNPay local signature verification rejects tampered amount');
$stats=['thang'=>[['thang'=>'2026-12','so_don'=>2,'dem_ban'=>3,'dem_kha_dung'=>32,'cong_suat'=>9.4,'doanh_thu'=>1234567]],'tong'=>['dem_ban'=>3,'cong_suat'=>9.4,'doanh_thu'=>1234567]];
$bytes=(new App\Services\RevenueWorkbook)->build($stats,'2026-12-01','2026-12-31');
check(str_starts_with($bytes,"PK\x03\x04"),'Native XLSX ZIP generated from synthetic input');
echo "NO DATABASE / NO LIVE PAYMENT: these checks do not run migrations, PHPUnit or gateway IPN.\n";
