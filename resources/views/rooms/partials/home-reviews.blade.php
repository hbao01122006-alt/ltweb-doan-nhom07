<section id="danh-gia" class="stay-home-section" aria-labelledby="review-heading">
  <div class="stay-section-head"><div><span class="stay-kicker">Trải nghiệm lưu trú</span><h2 id="review-heading">Đánh giá của khách ở homestay</h2><p>Đánh giá từ các đơn đã hoàn tất lưu trú, tổng hợp từ các phòng đang mở bán.</p></div>@auth<a class="btn btn-outline-success btn-sm" href="{{ route('bookings.mine', ['trang_thai' => 'da_tra_phong']) }}">Viết đánh giá</a>@else<a class="btn btn-outline-success btn-sm" href="{{ route('login') }}">Đăng nhập để đánh giá</a>@endauth</div>
  <div class="stay-review-overview"><div class="stay-review-score"><strong>{{ $reviewCount ? number_format($reviewAverage, 1, ',', '.') : '—' }}</strong><span>/ 5 sao</span></div><div class="stay-review-total"><h3>{{ $reviewCount ? \App\Models\DanhGia::NHAN_SAO[(int) round($reviewAverage)] : 'Chưa có đánh giá' }}</h3><p>{{ $reviewCount }} lượt đánh giá</p><small>Điểm trung bình trên thang 5 sao.</small></div><div class="stay-review-distribution">
  @foreach(array_reverse(\App\Models\DanhGia::NHAN_SAO, true) as $stars => $label)
    <div class="stay-rating-row"><span>{{ $stars }} ★ {{ $label }}</span><progress max="{{ max(1, $reviewCount) }}" value="{{ $reviewStats->get($stars, 0) }}" aria-label="{{ $label }}"></progress><span>{{ $reviewStats->get($stars, 0) }}</span></div>
  @endforeach
  </div></div>
  @if($recentReviews->isNotEmpty())<div class="stay-slider" data-slider><div class="stay-slider-track stay-review-track" role="group" tabindex="0" aria-label="Các đánh giá gần đây">
    @foreach($recentReviews as $review)
      @php $guest = $review->nguoiDung->ho_ten ?? 'Khách'; @endphp
      <article class="stay-review-card"><div class="stay-review-person"><span class="stay-avatar" aria-hidden="true">{{ mb_substr($guest, 0, 1) }}</span><div><strong>{{ $guest }}</strong><small>{{ $review->updated_at->format('d/m/Y') }}</small></div><strong class="stay-review-badge">{{ $review->so_sao }}/5</strong></div><div class="stay-review-stars" role="img" aria-label="{{ $review->so_sao }} trên 5 sao">{{ str_repeat('★', $review->so_sao) }}<span>{{ str_repeat('★', 5 - $review->so_sao) }}</span> <small>{{ $review->nhan_sao }}</small></div><p>{{ $review->nhan_xet }}</p><a href="{{ route('rooms.show', $review->phong) }}#room-reviews">{{ $review->phong->ten_phong }} →</a></article>
    @endforeach
  </div><button class="stay-slider-arrow prev" type="button" data-slide="-1" aria-label="Đánh giá trước">‹</button><button class="stay-slider-arrow next" type="button" data-slide="1" aria-label="Đánh giá tiếp theo">›</button></div>@else<p class="text-muted mt-3 mb-0">Chưa có nhận xét. Hãy chia sẻ trải nghiệm sau khi trả phòng.</p>@endif
</section>
