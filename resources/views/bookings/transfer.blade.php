@php
  $bank = config('homestay.vietqr');
  $bankId = trim((string) $bank['bank_id']);
  $account = trim((string) $bank['account_no']);
  $name = trim((string) $bank['account_name']);
  $available = preg_match('/^[a-z0-9]+$/i', $bankId)
      && preg_match('/^[0-9]+$/', $account)
      && trim($account, '0') !== ''
      && $name !== '';
@endphp
<section class="card card-body mb-3 stay-qr-card" id="thanh-toan-qr">
  <span class="stay-kicker">{{ $don->trang_thai === 'cho_coc' && $don->phuong_thuc_coc === 'tai_quay' && !$available ? 'Thanh toán tại quầy' : 'Thanh toán / QR' }}</span><h2 class="h5">{{ $tieuDe }}</h2>
  <div class="stay-qr-amount"><small>{{ $don->trang_thai === 'cho_coc' && $don->phuong_thuc_coc === 'tai_quay' && !$available ? 'Số tiền cần thanh toán tại quầy' : 'Số tiền cần thanh toán' }}</small><strong>{{ number_format($soTien, 0, ',', '.') }} ₫</strong></div>
  @if($don->trang_thai === 'cho_coc' && $don->phuong_thuc_coc === 'momo_qr')
    @include('bookings.momo-qr')
  @elseif($available)
    @php
      $params = http_build_query(['amount' => $soTien, 'addInfo' => $noiDung, 'accountName' => $name], '', '&', PHP_QUERY_RFC3986);
      $image = "https://img.vietqr.io/image/{$bankId}-{$account}-compact.svg?" . $params;
    @endphp
    <div class="stay-qr-image"><img width="240" src="{{ $image }}" alt="Mã VietQR chuyển khoản {{ $noiDung }}" referrerpolicy="no-referrer"><p class="small text-muted mb-0" data-qr-failed hidden>Không tải được QR. Bạn có thể nhập thủ công thông tin bên dưới.</p></div>
    <dl class="stay-transfer-info">
      <dt>Ngân hàng</dt><dd>{{ $bankId }}</dd>
      <dt>Số tài khoản</dt><dd>{{ $account }} <button type="button" class="btn btn-outline-success btn-sm" data-copy="{{ $account }}">Sao chép</button></dd>
      <dt>Chủ tài khoản</dt><dd>{{ $name }}</dd>
      <dt>Nội dung chuyển khoản</dt><dd>{{ $noiDung }} <button type="button" class="btn btn-outline-success btn-sm" data-copy="{{ $noiDung }}">Sao chép</button></dd>
      <dt>Số tiền (VND)</dt><dd>{{ number_format($soTien, 0, ',', '.') }} <button type="button" class="btn btn-outline-success btn-sm" data-copy="{{ $soTien }}">Sao chép</button></dd>
    </dl>
    <div class="alert alert-info small mb-0">Kiểm tra người nhận, số tiền và nội dung trước khi chuyển. Lễ tân ghi nhận sau khi đối chiếu giao dịch; quét QR không tự xác nhận thanh toán.</div>
  @elseif(!($don->trang_thai === 'da_nhan_phong' && \App\Support\MomoQr::available()))
    @if(app()->environment('local'))<div class="stay-qr-image"><img width="190" src="{{ asset('assets/stay/qr-demo.png') }}" alt="QR minh họa, không chuyển tiền"><strong class="d-block text-danger mt-1">QR DEMO – KHÔNG THANH TOÁN</strong></div>@endif
    <p class="mb-0 small">Vui lòng thanh toán tại quầy. Nếu muốn dùng phương thức online, hãy chọn VNPay Sandbox hoặc MoMo QR khi đặt đơn mới (nếu đang khả dụng). Không thanh toán hai lần cho cùng đơn. @if(app()->environment('local'))QR minh họa chỉ chứa văn bản thử nghiệm, không có tài khoản nhận tiền.@endif</p>
  @endif
  @if($don->trang_thai === 'da_nhan_phong' && \App\Support\MomoQr::available())
    <hr><h3 class="h6">Hoặc chuyển khoản bằng MoMo QR</h3>
    @include('bookings.momo-qr')
  @endif
</section>
