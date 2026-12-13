<section id="uu-dai" class="stay-home-section" aria-labelledby="coupon-heading">
  <div class="stay-section-head"><div><span class="stay-kicker">Ưu đãi kỳ nghỉ</span><h2 id="coupon-heading">Mã giảm giá dành cho bạn</h2><p>Nhập mã khi đặt phòng để nhận ưu đãi theo điều kiện áp dụng.</p></div>@guest<a class="btn btn-outline-success btn-sm" href="{{ route('register') }}">Đăng ký tài khoản</a>@endguest</div>
  @if($coupons->isEmpty())<p class="stay-empty">Hiện chưa có mã giảm giá còn hiệu lực.</p>@else
  <div class="stay-slider" data-slider><div class="stay-slider-track stay-coupon-track" role="group" tabindex="0" aria-label="Danh sách mã giảm giá">
    @foreach($coupons as $coupon)
    <article class="stay-coupon"><div class="stay-coupon-top"><span class="stay-coupon-icon" aria-hidden="true">%</span><div><h3>Giảm {{ $coupon->phan_tram_giam }}%</h3><p>{{ $coupon->mo_ta }}</p><small>Từ {{ $coupon->so_dem_toi_thieu }} đêm · Đến {{ \Illuminate\Support\Carbon::parse($coupon->ket_thuc)->format('d/m/Y') }}</small></div></div><div class="stay-coupon-bottom"><code>{{ $coupon->ma }}</code><button type="button" class="btn btn-sm btn-outline-success" data-copy="{{ $coupon->ma }}">Sao chép</button></div></article>
    @endforeach
  </div><button class="stay-slider-arrow prev" type="button" data-slide="-1" aria-label="Mã trước">‹</button><button class="stay-slider-arrow next" type="button" data-slide="1" aria-label="Mã tiếp theo">›</button></div>
  @endif
</section>
