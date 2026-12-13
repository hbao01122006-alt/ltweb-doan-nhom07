<?php
namespace App\Services;

use App\Models\Phong;
use Illuminate\Support\Facades\DB;

/** Quote only rooms available for the exact stay; final availability is rechecked when booking. */
class RoomRecommendationService
{
    public function recommend(array $d, PricingService $pricing): array
    {
        $start = $d['ngay_nhan']; $end = $d['ngay_tra'];
        $rooms = Phong::query()->where('dang_mo_ban',true)->where('so_khach_toi_da','>=',$d['so_khach'])
            ->when($d['khu_vuc'] ?? null,fn($q,$area)=>$q->where('khu_vuc',$area))
            ->whereNotExists(function($sub)use($start,$end){
                $sub->select(DB::raw(1))->from('chi_tiet_dat_phong as c')->join('dat_phong as d','d.id','=','c.dat_phong_id')
                    ->whereColumn('c.phong_id','phong.id')->whereIn('d.trang_thai',BookingService::ACTIVE_STATUSES)
                    ->where('c.ngay_nhan','<',$end)->where('c.ngay_tra','>',$start);
            })->whereNotExists(function($sub)use($start,$end){
                $sub->select(DB::raw(1))->from('dong_phong as dp')->whereColumn('dp.phong_id','phong.id')
                    ->where('dp.tu_ngay','<',$end)->where('dp.den_ngay','>',$start);
            });
        $best=[]; $total=0;
        $rooms->chunkById(100,function($batch)use($d,$pricing,$start,$end,&$best,&$total){
            foreach($batch as $room){
                $quote=$pricing->tinhGiaTungDem($room,$start,$end);
                $sum=$quote['tam_tinh'];$nights=$quote['so_dem'];
                if($nights<1||$sum>$d['ngan_sach']*$nights) continue;
                $total++;
                $best[]=['id'=>$room->id,'name'=>$room->ten_phong,'area'=>$room->khu_vuc,'total'=>$sum,'nights'=>$nights,
                    'url'=>route('rooms.show',[$room,'ngay_nhan'=>$start,'ngay_tra'=>$end,'so_khach'=>$d['so_khach']])];
                usort($best,fn($a,$b)=>($a['total']<=>$b['total'])?:($a['id']<=>$b['id']));
                if(count($best)>3)array_pop($best);
            }
        });
        return ['count'=>$total,'rooms'=>$best];
    }
}
