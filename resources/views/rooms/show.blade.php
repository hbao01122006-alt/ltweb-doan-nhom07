@extends('layouts.app')
@section('title', $phong->ten_phong . ' — Sóng & Phố Homestay')
@section('content')
@php
  $dateLabel = fn ($day) => \Illuminate\Support\Carbon::parse($day)->format('d/m/Y');
  $stayLabel = $dateLabel($ngayNhan) . ' – ' . $dateLabel($ngayTra);
  $money = fn ($amount) => number_format($amount, 0, ',', '.') . ' ₫';
  $deposit = (int) round($baoGia['tam_tinh'] * config('homestay.ty_le_coc'));
@endphp
<a class="stay-back" href="{{ route('rooms.index', ['ngay_nhan' => $ngayNhan, 'ngay_tra' => $ngayTra]) }}#phong-trong">← Quay lại danh sách phòng</a>
<header class="stay-detail-heading">
  <div class="stay-card-meta"><span>{{ $phong->khu_vuc }} · {{ $phong->loaiPhong->ten }}</span></div>
  <h1>{{ $phong->ten_phong }}</h1>
  <p>{{ $phong->dia_chi }} · Tối đa {{ $phong->so_khach_toi_da }} khách
    @if($diemTb) · ★ {{ number_format($diemTb, 1, ',', '.') }} / 5 @endif
  </p>
</header>
<div class="row g-4">
  <div class="col-lg-7">
    @include('rooms.partials.photo', ['room' => $phong, 'photoClass' => 'stay-detail-photo', 'eagerPhoto' => true])
    @include('rooms.partials.gallery')
    <section class="card card-body p-3 p-sm-4 mt-3" aria-labelledby="room-details">
      <h2 id="room-details" class="h5">Không gian và tiện nghi</h2>
      <p class="text-muted">{{ $phong->mo_ta }}</p>
      @if(!$phong->anh_url && $phong->anh_minh_hoa_url)
        <p class="room-photo-source"><span aria-hidden="true">ⓘ</span> Hình phòng mẫu được tạo bằng AI theo hạng phòng; không phải ảnh chụp tại địa chỉ này. Bố trí và tiện nghi thực tế cần được chủ nhà xác nhận.</p>
      @endif
      @if($phong->tienNghis->isNotEmpty())
        <ul class="stay-chips mb-0">@foreach($phong->tienNghis as $tn)<li>{{ $tn->ten }}</li>@endforeach</ul>
      @endif
    </section>
    <section class="card card-body p-3 p-sm-4 mt-3" aria-labelledby="nightly-price">
      <h2 id="nightly-price" class="h5">Giá từng đêm</h2>
      <p class="text-muted small mb-3" id="quote-range">{{ $stayLabel }}</p>
      <form method="GET" data-quote-url="{{ route('api.rooms.show', $phong) }}" class="row g-2 align-items-end mb-3">
        <div class="col-sm"><label class="form-label small" for="ngay_nhan">Nhận phòng</label><input id="ngay_nhan" type="date" name="ngay_nhan" value="{{ $ngayNhan }}" min="{{ now()->toDateString() }}" class="form-control" required></div>
        <div class="col-sm"><label class="form-label small" for="ngay_tra">Trả phòng</label><input id="ngay_tra" type="date" name="ngay_tra" value="{{ $ngayTra }}" class="form-control" required></div>
        <div class="col-sm-auto"><button class="btn btn-outline-success w-100">Xem lại giá</button></div>
      </form>
      <p id="quote-status" role="status" class="stay-quote-status small text-muted"></p>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th scope="col">Ngày</th><th scope="col">Loại giá</th><th scope="col" class="text-end">Đơn giá</th></tr></thead>
          <tbody id="quote-nights">
            @foreach($baoGia['gia_tung_dem'] as $dem)
              <tr><td>{{ $dateLabel($dem['ngay']) }}</td><td>{{ $dem['loai'] }}</td><td class="text-end text-nowrap">{{ $money($dem['don_gia']) }}</td></tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr><th colspan="2" id="quote-night-count">Tổng {{ $baoGia['so_dem'] }} đêm</th><td class="text-end text-nowrap fw-bold" id="quote-total">{{ $money($baoGia['tam_tinh']) }}</td></tr>
            <tr><th colspan="2">Cọc 30% trước ưu đãi</th><td class="text-end text-nowrap" id="quote-deposit">{{ $money($deposit) }}</td></tr>
          </tfoot>
        </table>
      </div>
    </section>
    <section class="card card-body p-3 p-sm-4 mt-3" aria-labelledby="room-reviews">
      <h2 id="room-reviews" class="h5">Đánh giá của khách đã lưu trú</h2>
      @forelse($danhGias as $dg)
        <div class="border-bottom py-2">
          <div class="fw-semibold">{{ $dg->nguoiDung->ho_ten ?? 'Khách' }} · <span class="stay-review-stars" role="img" aria-label="{{ $dg->so_sao }} trên 5 sao">{{ str_repeat('★', $dg->so_sao) }}<span>{{ str_repeat('★', 5 - $dg->so_sao) }}</span></span> · {{ $dg->nhan_sao }}</div>
          <small class="text-muted">{{ $dg->updated_at->format('d/m/Y') }}</small>
          <p class="mb-0 small">{{ $dg->nhan_xet }}</p>
        </div>
      @empty
        <p class="text-muted small mb-0">Chưa có đánh giá.</p>
      @endforelse
      <p class="small text-muted mt-3 mb-0">Chỉ khách đã hoàn tất trả phòng mới có thể đánh giá. @auth <a href="{{ route('bookings.mine', ['trang_thai' => 'da_tra_phong']) }}">Viết đánh giá trong đơn của tôi</a>@endauth</p>
    </section>
  </div>

  <aside class="col-lg-5">
    <div class="card card-body p-3 p-sm-4 stay-booking-card">
      <h2 class="h5 mb-2">Đặt phòng</h2>
      <div class="stay-booking-summary">
        <span data-booking-dates>{{ $stayLabel }}</span>
        <strong class="stay-availability {{ $conTrong ? 'stay-available' : 'stay-unavailable' }}" data-room-availability role="status">{{ $conTrong ? 'Còn trống' : 'Phòng không khả dụng' }}</strong>
      </div>
      @auth
        @if(auth()->user()->vai_tro === 'khach_hang')
        <form method="POST" action="{{ route('bookings.store') }}" id="booking-form" class="mt-3">
          @csrf
          <input type="hidden" name="phong_id" value="{{ $phong->id }}">
          <input type="hidden" name="ngay_nhan" value="{{ $ngayNhan }}">
          <input type="hidden" name="ngay_tra" value="{{ $ngayTra }}">
          <div class="mb-2"><label class="form-label small" for="ten_khach">Họ tên khách</label><input id="ten_khach" type="text" name="ten_khach" value="{{ old('ten_khach', auth()->user()->ho_ten) }}" class="form-control" required maxlength="120"></div>
          <div class="mb-2"><label class="form-label small" for="sdt_khach">Số điện thoại</label><input id="sdt_khach" type="tel" name="sdt_khach" value="{{ old('sdt_khach', auth()->user()->so_dien_thoai) }}" class="form-control" required placeholder="0905123456"></div>
          <div class="mb-2"><label class="form-label small" for="booking-guests">Số khách</label><input id="booking-guests" type="number" name="so_khach" value="{{ old('so_khach', $soKhachGoiY ?? min(2, $phong->so_khach_toi_da)) }}" min="1" max="{{ $phong->so_khach_toi_da }}" class="form-control" required></div>
          <div class="mb-2"><label class="form-label small" for="ma_giam_gia">Mã giảm giá</label><input id="ma_giam_gia" type="text" name="ma_giam_gia" value="{{ old('ma_giam_gia') }}" placeholder="Không bắt buộc" class="form-control" maxlength="30"></div>
          <div class="mb-3">
            <fieldset class="border rounded-3 p-3">
              <legend class="float-none w-auto h6 px-1 mb-2">Phương thức đặt cọc</legend>
              @php
                $vnPayReady = \App\Services\VnPaySandboxService::configured();
                $momoReady = \App\Support\MomoQr::available();
                $allowed = ['tai_quay'];
                if($vnPayReady) $allowed[] = 'vnpay_qr';
                if($momoReady) $allowed[] = 'momo_qr';
                $selected = old('phuong_thuc_coc', $vnPayReady ? 'vnpay_qr' : 'tai_quay');
                if(!in_array($selected, $allowed, true)) $selected = 'tai_quay';
              @endphp
              <label class="d-flex gap-2 align-items-start border rounded-3 p-2 mb-2">
                <input class="form-check-input" type="radio" name="phuong_thuc_coc" value="vnpay_qr" @checked($selected === 'vnpay_qr') @disabled(!$vnPayReady) required>
                <span><strong>VNPay Sandbox</strong><br><small class="text-muted">Thanh toán thử nghiệm, không mất tiền thật; tự xác nhận qua IPN.</small>
                @unless($vnPayReady)<small class="d-block text-danger">Chưa cấu hình cổng thử nghiệm.</small>@endunless</span>
              </label>
              <label class="d-flex gap-2 align-items-start border rounded-3 p-2 mb-2">
                <input class="form-check-input" type="radio" name="phuong_thuc_coc" value="momo_qr" @checked($selected === 'momo_qr') @disabled(!$momoReady) required>
                <span><strong style="color:#a50064">MoMo QR</strong><br><small class="text-muted">Chuyển tiền thật bằng QR tĩnh; lễ tân đối soát.</small>
                @unless($momoReady)<small class="d-block text-muted">Chưa bật QR người nhận.</small>@endunless</span>
              </label>
              <label class="d-flex gap-2 align-items-start border rounded-3 p-2">
                <input class="form-check-input" type="radio" name="phuong_thuc_coc" value="tai_quay" @checked($selected === 'tai_quay') required>
                <span><strong>{{ app()->environment('production') ? 'Tiền mặt tại quầy' : 'Tại quầy / VietQR' }}</strong><br><small class="text-muted">Lễ tân xác nhận sau khi thu tiền.</small></span>
              </label>
              <p class="small text-muted mt-2 mb-0">Chỉ thanh toán một lần cho mỗi khoản cọc. Số tiền được tính tại máy chủ.</p>
            </fieldset>
          </div>
          <p class="small text-muted">Cọc 30% sau ưu đãi. Đơn VNPay mở cổng thử nghiệm; đơn MoMo hiển thị QR người nhận.</p>
          <button type="submit" class="btn btn-success w-100" @disabled(!$conTrong)>Xác nhận đặt phòng</button>
          <p class="small text-muted mt-2 mb-0">Đơn chưa cọc sau {{ config('homestay.het_han_coc_phut') }} phút sẽ tự hủy.</p>
        </form>
        @else
          <p class="alert alert-info mt-3">Chỉ tài khoản khách hàng mới được đặt phòng.</p>
        @endif
        <form method="POST" action="{{ route('saved.update', $phong) }}" class="mt-3" data-save-room>
          @csrf
          <input type="hidden" name="luu" value="{{ $daLuu ? 0 : 1 }}">
          <button class="btn btn-outline-success btn-sm">{{ $daLuu ? 'Bỏ lưu phòng' : 'Lưu phòng' }}</button>
          <span class="small ms-2" role="status"></span>
        </form>
      @else
        <p class="mt-3 mb-2">Đăng nhập để gửi yêu cầu đặt phòng.</p>
        <a href="{{ route('login') }}" class="btn btn-success">Đăng nhập</a>
      @endauth
      @if($phong->vi_do !== null && $phong->kinh_do !== null)
        <a class="small mt-3" rel="noopener noreferrer" target="_blank"
           href="https://www.openstreetmap.org/?mlat={{ $phong->vi_do }}&amp;mlon={{ $phong->kinh_do }}#map=16/{{ $phong->vi_do }}/{{ $phong->kinh_do }}">Xem vị trí trên bản đồ ↗</a>
      @endif
    </div>
  </aside>
</div>
@endsection
