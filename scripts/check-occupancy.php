<?php
require __DIR__.'/../app/Support/DateRange.php';
require __DIR__.'/../app/Support/OccupancyMath.php';
use App\Support\OccupancyMath as M;
use App\Support\DateRange as D;
function verify($a,$b,$label){if($a!==$b){fwrite(STDERR,"FAIL $label: ".var_export($a,true)."\n");exit(1);}echo "PASS $label: ".var_export($a,true)."\n";}
$start='2026-12-01';$end='2026-12-11';
$closures=[1=>[['2026-12-02','2026-12-05'],['2026-12-04','2026-12-07']],2=>[['2026-11-30','2026-12-02']],3=>[['2026-12-01','2026-12-11']]];
verify(M::closedNights($closures[1],$start,$end),5,'overlapping closure union');
verify(M::availableNights([1,2],$closures,$start,$end),14,'inactive room and its closure excluded');
verify(M::percent(7,14),50.0,'occupancy 7/14');
verify(M::availableNights([], $closures,$start,$end),0,'all rooms inactive');
verify(M::percent(0,0),0.0,'zero denominator');
verify(M::availableNights([3],$closures,$start,$end),0,'active room fully closed');
verify(D::overlaps('2026-12-20','2026-12-23','2026-12-21','2026-12-24'),true,'overlapping stay');
verify(D::overlaps('2026-12-20','2026-12-23','2026-12-23','2026-12-25'),false,'same-day checkout/check-in');
echo "Pure calculation checks only; no MySQL concurrency or gateway test.\n";
