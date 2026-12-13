<section id="kham-pha" class="stay-home-section" aria-labelledby="explore-heading">
  <div class="stay-section-head"><div><span class="stay-kicker">Tìm cảm hứng cho chuyến đi</span><h2 id="explore-heading">Khám phá homestay Đà Nẵng – Hội An</h2><p>Trượt ngang hoặc kéo chuột để xem thêm chỗ nghỉ. Chọn phòng để kiểm tra ngày và giá.</p></div><a href="#phong-trong" class="btn btn-outline-success btn-sm">Xem phòng còn trống</a></div>
  <div class="stay-destination-grid">
    @foreach(['Đà Nẵng' => ['bungalow.webp', 'Biển xanh, không gian nghỉ dưỡng'], 'Hội An' => ['courtyard.webp', 'Phố cổ, sân vườn và nhịp sống chậm']] as $area => [$photo, $tagline])
      <a class="stay-destination" href="{{ route('rooms.index', ['khu_vuc' => $area, 'ngay_nhan' => $ngayNhan, 'ngay_tra' => $ngayTra, 'so_khach' => $filters['so_khach']]) }}#phong-trong" style="--destination-image: url('{{ asset('assets/stay/'.$photo) }}')"><div><small>{{ $tagline }}</small><h3>{{ $area }}</h3><span>{{ $roomStats->get($area)?->total ?? 0 }} phòng đang mở bán →</span></div></a>
    @endforeach
  </div>
  @if($featured->isNotEmpty())
  <div class="stay-slider" data-slider><div class="stay-slider-track stay-featured-track" role="group" tabindex="0" aria-label="Khám phá các phòng cho thuê">
    @foreach($featured as $room)
    <article class="stay-card stay-featured-card">
      @include('rooms.partials.photo', ['room' => $room])
      <div class="stay-card-body"><div class="stay-card-meta"><span>{{ $room->khu_vuc }} · {{ $room->loaiPhong->ten }}</span>@if($room->danh_gias_avg_so_sao)<span class="stay-rating">★ {{ number_format($room->danh_gias_avg_so_sao, 1, ',', '.') }}</span>@endif</div><h3>{{ $room->ten_phong }}</h3><p class="stay-card-address">Tối đa {{ $room->so_khach_toi_da }} khách</p><div class="stay-card-price"><div><strong>{{ number_format($room->gia_co_ban, 0, ',', '.') }} ₫</strong><small>Giá cơ bản / đêm</small></div><a class="btn btn-outline-success btn-sm stretched-link" href="{{ route('rooms.show', [$room, 'ngay_nhan' => $ngayNhan, 'ngay_tra' => $ngayTra, 'so_khach' => $filters['so_khach']]) }}">Xem phòng ↗</a></div></div>
    </article>
    @endforeach
  </div><button class="stay-slider-arrow prev" type="button" data-slide="-1" aria-label="Phòng trước">‹</button><button class="stay-slider-arrow next" type="button" data-slide="1" aria-label="Phòng tiếp theo">›</button></div>
  <p class="stay-slider-hint">Giá và tình trạng còn trống được kiểm tra theo ngày nhận – trả phòng.</p>
  @endif
</section>
