@php $selectedStars = (int) ($review->so_sao ?? 0); @endphp
<section class="stay-review-form" data-rating>
  <h2 class="h6">Đánh giá kỳ lưu trú</h2>
  @if($review)<p class="small text-muted">Bạn đã đánh giá {{ $review->so_sao }} sao – {{ $review->nhan_sao }}. Có thể cập nhật nhận xét.</p>@endif
  @if($review && !$review->dang_hien_thi)<p class="alert alert-warning small">Đánh giá đang được ẩn: {{ $review->ly_do_an }}. Bạn có thể cập nhật nội dung và liên hệ hỗ trợ để yêu cầu kiểm tra lại.</p>@endif
  <form method="POST" action="{{ route('reviews.store', $don) }}">
    @csrf
    <fieldset class="stay-star-fieldset"><legend class="small fw-semibold mb-2">Bạn hài lòng với kỳ nghỉ như thế nào?</legend><div class="stay-star-options">
    @foreach(\App\Models\DanhGia::NHAN_SAO as $stars => $label)
      <label class="stay-star-option"><input type="radio" name="so_sao" value="{{ $stars }}" data-rating-label="{{ $label }}" @checked($selectedStars === $stars) required><span class="stay-star-symbol" aria-hidden="true">★</span><span>{{ $stars }} sao</span><small>{{ $label }}</small></label>
    @endforeach
    </div><p class="small mt-2 mb-2" aria-live="polite" data-rating-status>{{ $review ? $review->so_sao.' sao – '.$review->nhan_sao : 'Chọn từ 1 đến 5 sao.' }}</p></fieldset>
    <label for="review-{{ $don->id }}" class="form-label small">Nhận xét về kỳ lưu trú</label><textarea id="review-{{ $don->id }}" name="nhan_xet" class="form-control" rows="3" minlength="5" maxlength="1000" placeholder="Chia sẻ về phòng, tiện nghi hoặc trải nghiệm của bạn…" required>{{ $review->nhan_xet ?? '' }}</textarea>
    <button class="btn btn-success btn-sm mt-3">{{ $review ? 'Cập nhật đánh giá' : 'Gửi đánh giá' }}</button>
  </form>
</section>
