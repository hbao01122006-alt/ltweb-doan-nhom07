@php
$images = collect();
if($phong->anh_url || $phong->anh_minh_hoa_url) {
    $images->push(['url'=>$phong->anh_url ?: $phong->anh_minh_hoa_url,'title'=>'Không gian phòng','pano'=>false]);
}
foreach($phong->gallery as $a) $images->push(['url'=>$a->url,'title'=>$a->tieu_de,'pano'=>$a->toan_canh]);
// Only use the spherical AI design concepts for demo rooms without owner-uploaded photos.
$aiPano = $phong->gallery->isEmpty() ? $phong->panorama_ai : null;
if($aiPano) {
    $base = 'assets/tour-ai/'.$aiPano;
    foreach(['view'=>'Góc tổng quan','detail'=>'Góc bên trái','other'=>'Góc bên phải'] as $view=>$label) {
        $images->push(['url'=>asset($base.'-'.$view.'.webp'),'title'=>$label,'pano'=>false,'ai'=>true]);
    }
    $images->push(['url'=>asset($base.'.jpg'),'title'=>'Toàn cảnh thiết kế AI','pano'=>true,'ai'=>true,'yaw'=>0]);
}
$panoIndex = $images->search(fn($a) => $a['pano']);
@endphp
@if($images->isNotEmpty())
<div class="room-gallery-tools">
  <div><strong>Khám phá không gian</strong><small>{{ $images->count() }} ảnh · Xem lớn, thu phóng và kéo để xem chi tiết</small></div>
  <button type="button" data-photo-open data-photo-index="0" class="btn btn-outline-success btn-sm">Xem thư viện ảnh</button>
</div>
@if($panoIndex !== false)
<div class="tour-invite"><div><strong>Tham quan phòng 360°</strong><small>Kéo chuột xoay mọi hướng, cuộn để phóng to. @if($aiPano)· Panorama thiết kế AI, không phải ảnh chụp.@endif</small></div><button type="button" data-photo-open data-photo-index="{{ $panoIndex }}" class="btn btn-success">Mở tour 360°</button></div>
@endif
<div class="photo-gallery-strip" role="group" aria-label="Ảnh các góc phòng">@foreach($images as $i=>$a)<button type="button" data-photo-open data-photo-index="{{ $i }}"><img src="{{ $a['pano'] && $aiPano ? asset('assets/tour-ai/'.$aiPano.'-view.webp') : $a['url'] }}" alt="{{ $a['title'] }}" loading="lazy"><small>{{ $a['pano']?'360° · ':'' }}{{ $a['title'] }}</small></button>@endforeach</div>
<dialog class="photo-dialog tour-dialog" id="room-photo-dialog" data-photo-gallery data-default-index="0">
<header><div><strong>{{ $phong->ten_phong }}</strong><small data-photo-caption></small></div><div class="tour-header-actions"><button type="button" data-photo-fullscreen aria-label="Toàn màn hình">⛶</button><button type="button" data-photo-close aria-label="Đóng trình xem">×</button></div></header>
<div class="photo-stage" role="group" tabindex="0" aria-label="Kéo ảnh hoặc dùng phím mũi tên" data-photo-stage><img src="{{ $images->first()['url'] }}" alt="Ảnh phòng" data-view-img draggable="false"><canvas data-pano-canvas hidden aria-label="Ảnh toàn cảnh 360 độ"></canvas><div class="tour-compass" role="img" data-tour-compass hidden aria-label="Hướng nhìn"><span data-compass-needle>▲</span><small>Góc nhìn</small></div><button type="button" class="tour-hotspot" data-tour-hotspot hidden><span>➜</span><small data-hotspot-label></small></button><button type="button" class="photo-arrow prev" data-photo-prev @if($images->count() < 2) hidden @endif aria-label="Ảnh trước">‹</button><button type="button" class="photo-arrow next" data-photo-next @if($images->count() < 2) hidden @endif aria-label="Ảnh tiếp theo">›</button></div>
<div class="tour-position-bar" data-tour-positions hidden><strong>Vị trí quan sát:</strong><div>@foreach($images as $i=>$a)@if(!empty($a['tour']))<button type="button" data-tour-position="{{ $i }}">{{ $a['title'] }}</button>@endif @endforeach</div></div>
<div class="photo-controls"><button type="button" data-photo-zoom="-1" aria-label="Thu nhỏ">−</button><button type="button" data-photo-zoom="1" aria-label="Phóng to">+</button><button type="button" data-photo-reset>Đặt lại</button><span data-photo-help role="status"></span><span data-photo-count></span></div>
<div hidden data-photo-items>@foreach($images as $a)<span data-url="{{ $a['url'] }}" data-title="{{ $a['title'] }}" data-pano="{{ $a['pano']?'1':'0' }}" data-ai="{{ !empty($a['ai'])?'1':'0' }}" data-tour="{{ !empty($a['tour'])?'1':'0' }}" data-yaw="{{ $a['yaw'] ?? 0 }}" data-link-yaw="{{ $a['link_yaw'] ?? 0 }}" data-link-pitch="{{ $a['link_pitch'] ?? 0 }}"></span>@endforeach</div></dialog>
@endif
