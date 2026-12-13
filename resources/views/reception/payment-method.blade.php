<label class="d-block small mb-1">
  {{ $label }}
  <select class="form-select form-select-sm" name="kenh">
    @if(!empty($isDeposit) && $don->phuong_thuc_coc === 'momo_qr')
      <option value="momo">MoMo QR</option>
    @else
      <option value="tien_mat">Tiền mặt</option>
      @if(!app()->environment('production'))<option value="vietqr">Chuyển khoản ngân hàng</option>@endif
      @if(empty($isDeposit) && \App\Support\MomoQr::manualAllowed())<option value="momo">MoMo QR (đối soát thực nhận)</option>@endif
    @endif
  </select>
</label>
@if(\App\Support\MomoQr::manualAllowed() && (empty($isDeposit) || $don->phuong_thuc_coc === 'momo_qr'))
  <label class="d-block small mb-2">Mã giao dịch thực nhận (bắt buộc với MoMo)
    <input class="form-control form-control-sm" name="ma_giao_dich_momo" maxlength="50" placeholder="Mã trên sao kê" @if(!empty($isDeposit) && $don->phuong_thuc_coc === 'momo_qr') required @endif>
  </label>
  <p class="small text-muted mb-1">Chỉ xác nhận sau khi kiểm tra người gửi, số tiền và nội dung.</p>
@endif
