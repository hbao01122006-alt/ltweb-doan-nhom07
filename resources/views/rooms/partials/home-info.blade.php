<section id="gioi-thieu" class="stay-home-section stay-about" aria-labelledby="about-heading">
  <div class="stay-about-image"><img src="{{ asset('assets/stay/courtyard.webp') }}" loading="lazy" alt="Sân vườn homestay minh họa"></div>
  <div class="stay-about-copy"><span class="stay-kicker">Sóng &amp; Phố Homestay</span><h2 id="about-heading">Một kỳ nghỉ, hai sắc màu Đà Nẵng – Hội An</h2><p>Đà Nẵng mang đến không gian biển, nhịp sống thành phố và những khu nghỉ dưỡng gần Mỹ Khê, Sơn Trà. Hội An là lựa chọn cho những ngày thư giãn bên phố cổ, những con đường nhỏ và không gian sân vườn gần An Bàng, Cửa Đại.</p><p>Sóng &amp; Phố là website đặt phòng homestay theo ngày, với các lựa chọn studio, bungalow, biệt thự mini và phòng gia đình. Bạn có thể kiểm tra phòng trống, xem giá từng đêm, chọn tiện nghi, đặt cọc và quản lý chuyến đi trên cùng một tài khoản.</p><div class="stay-about-stats"><div><strong>{{ $roomStats->sum('total') }}</strong><span>Phòng đang mở bán</span></div><div><strong>2</strong><span>Khu vực khám phá</span></div><div><strong>{{ (int) (config('homestay.ty_le_coc') * 100) }}%</strong><span>Đặt cọc giữ phòng</span></div></div><a href="#tim-phong" class="btn btn-success">Tìm phòng phù hợp →</a></div>
</section>
<section id="loi-ich" class="stay-home-section" aria-labelledby="benefits-heading">
  <div class="stay-section-head"><div><span class="stay-kicker">An tâm cho mỗi chuyến đi</span><h2 id="benefits-heading">Tại sao nên đặt phòng với Sóng &amp; Phố?</h2></div></div>
  <div class="stay-benefits">
    @foreach([['calendar','Đặt phòng linh hoạt','Chọn khoảng ngày, kiểm tra phòng trống và xem giá từng đêm trước khi xác nhận.'], ['shield','Thanh toán minh bạch','Cọc 30% sau ưu đãi; hỗ trợ VietQR hoặc VNPay Sandbox khi đã cấu hình.'], ['star','Trải nghiệm đáng tin cậy','Chỉ khách đã trả phòng mới được đánh giá; quản lý đơn và lịch chuyến đi trên tài khoản.']] as [$icon, $title, $desc])
    <article><span class="stay-benefit-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">@if($icon === 'calendar')<rect x="5" y="7" width="22" height="21" rx="4"/><path d="M10 4v6m12-6v6M5 14h22m-17 6 4 4 8-8"/>@elseif($icon === 'shield')<path d="M16 3 27 7v9c0 6-5 10-11 13C10 26 5 22 5 16V7l11-4Z M11 16l4 4 7-8"/>@else<path d="m16 3 4 8 9 1-6.5 6.5 1.5 9L16 23l-8 4.5 1.5-9L3 12l9-1 4-8Z"/>@endif</svg></span><div><h3>{{ $title }}</h3><p>{{ $desc }}</p></div></article>
    @endforeach
  </div>
</section>
<section id="cau-hoi" class="stay-home-section" aria-labelledby="faq-heading">
  <div class="stay-section-head"><div><span class="stay-kicker">Thông tin hữu ích</span><h2 id="faq-heading">Các câu hỏi thường gặp</h2></div></div>
  @php
    $roomCount = $roomStats->sum('total');
    $minPrice = $roomStats->min('min_price');
    $faqs = [
      ['Nên ở khu vực nào tại Đà Nẵng?', 'Bạn có thể tham khảo An Thượng, Mỹ Khê, Mân Thái hoặc Khuê Mỹ trong danh mục phòng. Chọn khu vực phù hợp với lịch trình và nhu cầu nghỉ dưỡng.'],
      ['Nên chọn homestay ở đâu tại Hội An?', 'Phố cổ, Cẩm Châu, An Bàng và Cửa Đại là các khu vực có phòng trong danh mục mẫu. Bạn có thể lọc theo tên khu vực hoặc địa chỉ.'],
      ['Có bao nhiêu phòng homestay đang mở bán?', 'Hiện có '.$roomCount.' phòng đang mở bán trên hệ thống. Số phòng còn trống phụ thuộc vào ngày và sức chứa bạn chọn.'],
      ['Giá thuê homestay thấp nhất là bao nhiêu?', $minPrice !== null ? 'Giá cơ bản thấp nhất hiện tại là '.number_format($minPrice, 0, ',', '.').' ₫/đêm. Giá thực tế có thể thay đổi theo ngày, cuối tuần, dịp lễ và ưu đãi.' : 'Hiện chưa có phòng đang mở bán.'],
      ['Tôi đặt cọc và thanh toán bằng QR như thế nào?', 'Chọn phòng, tạo đơn và mở chi tiết đơn để xem VietQR nếu đã cấu hình ngân hàng, hoặc chọn VNPay Sandbox khi được bật. Mức cọc là 30% tổng tiền sau ưu đãi. Lễ tân đối chiếu chuyển khoản trước khi xác nhận.'],
      ['Hủy đặt phòng có được hoàn tiền cọc không?', 'Theo chính sách hiện tại: hủy trước ít nhất 7 ngày được hoàn 100% tiền cọc đã trả; từ 3 đến dưới 7 ngày được hoàn 50%; dưới 3 ngày không hoàn. Việc hoàn tiền được đối soát theo giao dịch.'],
      ['Làm sao để đánh giá phòng từ 1 đến 5 sao?', 'Đăng nhập, mở Đơn của tôi và chọn đơn đã trả phòng. Chọn số sao, nhập nhận xét rồi gửi; có thể cập nhật đánh giá sau đó.'],
    ];
  @endphp
  <div class="stay-faq-layout"><div class="stay-faq-list">@foreach($faqs as [$question, $answer])<details><summary>{{ $question }}<span aria-hidden="true">⌄</span></summary><p>{{ $answer }}</p></details>@endforeach</div><div class="stay-faq-art" aria-hidden="true"><svg viewBox="0 0 220 220"><ellipse cx="110" cy="195" rx="65" ry="12" fill="#dcefe8"/><path d="M185 140q-8 21 4 38-22-3-39-17" fill="#08796f"/><circle cx="110" cy="94" r="77" fill="#08796f"/><circle cx="110" cy="83" r="70" fill="#b6e9d8"/><path d="M81 48q29-17 57-4" fill="none" stroke="#f4fffb" stroke-width="10" stroke-linecap="round"/><text x="110" y="121" text-anchor="middle" font-size="99" font-weight="700" fill="#07534d">?</text></svg><strong>Bạn cần biết thêm?</strong><a href="#tim-phong">Bắt đầu tìm phòng</a></div></div>
</section>
<section id="khu-vuc-noi-bat" class="stay-home-section" aria-labelledby="areas-heading">
  <div class="stay-section-head"><div><span class="stay-kicker">Lên kế hoạch lưu trú</span><h2 id="areas-heading">Homestay theo khu vực nổi bật</h2></div></div>
  <ul class="nav nav-tabs stay-area-tabs" role="tablist">
    @foreach(['da-nang' => 'Đà Nẵng', 'hoi-an' => 'Hội An', 'nearby' => 'Gần địa điểm nổi bật'] as $key => $title)<li class="nav-item" role="presentation"><button class="nav-link @if($loop->first) active @endif" type="button" data-bs-toggle="tab" data-bs-target="#area-{{ $key }}" id="tab-{{ $key }}" role="tab" aria-controls="area-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $title }}</button></li>@endforeach
  </ul>
  <div class="tab-content pt-3">
    @foreach(['da-nang' => ['Đà Nẵng' => ['An Thượng', 'Mỹ Khê', 'Sơn Trà', 'Mân Thái', 'Khuê Mỹ', 'Phước Mỹ']], 'hoi-an' => ['Hội An' => ['Phố cổ', 'Cẩm Châu', 'An Bàng', 'Cửa Đại', 'Cẩm An']], 'nearby' => ['Đà Nẵng' => ['Mỹ Khê', 'Mân Thái'], 'Hội An' => ['Phố cổ', 'An Bàng', 'Cửa Đại']]] as $key => $groups)
    <div class="tab-pane fade @if($loop->first) show active @endif" id="area-{{ $key }}" role="tabpanel" aria-labelledby="tab-{{ $key }}"><div class="stay-area-links">@foreach($groups as $area => $names)@foreach($names as $name)<a href="{{ route('rooms.index', ['khu_vuc' => $area, 'q' => $name, 'ngay_nhan' => $ngayNhan, 'ngay_tra' => $ngayTra, 'so_khach' => $filters['so_khach']]) }}#phong-trong">Homestay {{ $name }} →</a>@endforeach @endforeach</div></div>
    @endforeach
  </div>
</section>
