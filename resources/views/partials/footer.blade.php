<footer class="stay-footer stay-footer-expanded">
  <div class="stay-shell">
    <div class="stay-footer-grid">
      <div><a class="stay-brand" href="{{ route('rooms.index') }}"><span class="stay-mark" aria-hidden="true">S<span>&amp;</span>P</span><span><strong>Sóng &amp; Phố</strong><small>HOMESTAY</small></span></a><p>Đà Nẵng – Hội An<br>Đặt phòng theo khoảng ngày, trải nghiệm theo cách của bạn.</p></div>
      <div><h2>Hỗ trợ</h2><a href="{{ route('bookings.mine') }}">Quản lý chuyến đi</a><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#cau-hoi">Câu hỏi thường gặp</a>@guest<a href="{{ route('password.request') }}">Quên mật khẩu</a>@endguest</div>
      <div><h2>Khám phá thêm</h2><a href="{{ route('rooms.index', ['khu_vuc' => 'Đà Nẵng']) }}#phong-trong">Homestay Đà Nẵng</a><a href="{{ route('rooms.index', ['khu_vuc' => 'Hội An']) }}#phong-trong">Homestay Hội An</a><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#uu-dai">Mã giảm giá</a><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#danh-gia">Đánh giá khách lưu trú</a></div>
      <div><h2>Điều khoản &amp; thanh toán</h2><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#cau-hoi">Chính sách đặt cọc</a><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#cau-hoi">Chính sách hủy phòng</a><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#loi-ich">Phương thức thanh toán</a><a href="{{ route('account.edit') }}">Cài đặt tài khoản</a></div>
      <div><h2>Về chúng tôi</h2><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#gioi-thieu">Giới thiệu Sóng &amp; Phố</a><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#loi-ich">Vì sao chọn chúng tôi</a><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#khu-vuc-noi-bat">Khu vực nổi bật</a><a href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#tim-phong">Tìm phòng</a></div>
    </div>
    <div class="stay-footer-local"><span aria-hidden="true">🇻🇳</span> Tiếng Việt <span class="stay-footer-currency">VND (₫)</span></div>
    <div class="stay-footer-bottom"><span>© {{ now()->year }} Sóng &amp; Phố Homestay</span><span>Đồ án LTW06 · Dữ liệu mẫu, hình ảnh thiết kế bằng AI hoặc ảnh tham khảo phục vụ học tập</span></div>
  </div>
</footer>
