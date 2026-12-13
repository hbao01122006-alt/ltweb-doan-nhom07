@if(\App\Support\MomoQr::canShow($don))
  <div class="border rounded-4 p-3 mb-2 bg-white text-center">
    <span class="badge rounded-pill mb-2" style="background:#a50064;color:white">MoMo · VietQR / NAPAS</span>
    <img src="{{ route('payment.momo.qr', $don) }}" alt="Mã QR MoMo của người nhận đã cấu hình" class="img-fluid rounded-3 d-block mx-auto" style="max-width:min(100%,350px)" width="350">
    <p class="small text-muted mt-2 mb-0">Đối chiếu tên người nhận trên QR với tên hiển thị trong ứng dụng.</p>
  </div>
  <dl class="stay-transfer-info">
    <dt>Số tiền cần chuyển</dt><dd>{{ number_format($soTien,0,',','.') }} ₫ <button type="button" class="btn btn-outline-success btn-sm" data-copy="{{ $soTien }}">Sao chép</button></dd>
    <dt>Nội dung chuyển khoản</dt><dd>{{ $noiDung }} <button type="button" class="btn btn-outline-success btn-sm" data-copy="{{ $noiDung }}">Sao chép</button></dd>
  </dl>
  <div class="alert alert-warning small mb-2"><strong>Chuyển tiền thật, không phải Sandbox.</strong> QR tĩnh: tự nhập đúng số tiền và nội dung, kiểm tra tên người nhận trên ứng dụng trước khi xác nhận. Lễ tân kiểm tra giao dịch thực nhận mới cập nhật đơn. Không chuyển nếu đã quá hạn giữ phòng hoặc đã thanh toán.</div>
  <a class="btn btn-outline-success btn-sm" href="{{ route('support.index',['dat_phong_id'=>$don->id]) }}">Đã chuyển tiền? Liên hệ lễ tân để đối soát</a>
@else
  <p class="alert alert-info small mb-0">QR MoMo đang tạm tắt. Vui lòng liên hệ lễ tân trước khi thanh toán.</p>
@endif
