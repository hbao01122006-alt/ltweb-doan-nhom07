@extends('layouts.app')
@section('title', 'Chi tiết đơn ' . $don->ma_don)
@section('content')
<a class="btn btn-outline-secondary btn-sm mb-3" href="{{ route('bookings.mine') }}">Về đơn của tôi</a>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><h1 class="h3">Đơn {{ $don->ma_don }}</h1><a class="btn btn-outline-success btn-sm" href="{{ route('support.index',['dat_phong_id'=>$don->id,'loai'=>'khieu_nai']) }}">Hỗ trợ / khiếu nại đơn này</a></div>
<p><span class="badge bg-{{ $don->mau_trang_thai }}">{{ $don->nhan_trang_thai }}</span></p>
<div class="row g-3">
  <div class="col-lg-7">
    @foreach($don->chiTiet as $ct)
      <section class="card card-body mb-3">
        <h2 class="h5">{{ $ct->phong->ten_phong }}</h2>
        <p>{{ $ct->ngay_nhan }} đến {{ $ct->ngay_tra }} · {{ $ct->so_dem }} đêm</p>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th scope="col">Đêm</th><th scope="col">Loại giá</th><th scope="col" class="text-end">Đơn giá</th></tr></thead>
            <tbody>@foreach($ct->gia_tung_dem as $dem)
              <tr><td>{{ $dem['ngay'] }}</td><td>{{ $dem['loai'] }}</td><td class="text-end text-nowrap">{{ number_format($dem['don_gia'], 0, ',', '.') }} ₫</td></tr>
            @endforeach</tbody>
          </table>
        </div>
      </section>
    @endforeach
  </div>
  <div class="col-lg-5">
    <section class="card card-body mb-3">
      <h2 class="h5">Thông tin đặt phòng</h2>
      <dl class="mb-0">
        <dt>Khách liên hệ</dt><dd>{{ $don->ten_khach }} · {{ $don->sdt_khach }} · {{ $don->so_khach }} khách</dd>
        <dt>Tạm tính</dt><dd>{{ number_format($don->tam_tinh, 0, ',', '.') }} ₫</dd>
        <dt>Giảm giá</dt><dd>{{ number_format($don->tien_giam, 0, ',', '.') }} ₫</dd>
        <dt>Tổng tiền</dt><dd>{{ number_format($don->tong_tien, 0, ',', '.') }} ₫</dd>
        <dt>Mức đặt cọc</dt><dd>{{ number_format($don->tien_coc, 0, ',', '.') }} ₫ · {{ $don->nhan_phuong_thuc_coc }}</dd>
        @if($don->trang_thai === 'da_huy')
          <dt>Lý do hủy</dt><dd>{{ $don->ly_do_huy }}</dd>
          <dt>Hoàn cọc theo chính sách</dt><dd>{{ number_format($don->tien_hoan_coc, 0, ',', '.') }} ₫</dd>
        @endif
        @if($don->ghi_chu)<dt>Ghi chú</dt><dd>{{ $don->ghi_chu }}</dd>@endif
      </dl>
    </section>
    @if($don->trang_thai === 'cho_coc' && in_array($don->phuong_thuc_coc, ['tai_quay','momo_qr'], true) && $don->tien_coc > 0)
      @if($don->created_at->copy()->addMinutes((int) config('homestay.het_han_coc_phut'))->isFuture())
        @include('bookings.transfer', ['tieuDe' => $don->phuong_thuc_coc === 'momo_qr' ? 'Đặt cọc qua MoMo QR' : (app()->environment('production') ? 'Đặt cọc tại quầy' : 'Chuyển khoản đặt cọc'), 'soTien' => (int) $don->tien_coc, 'noiDung' => 'COC ' . $don->ma_don])
      @else
        <p class="alert alert-warning">Đã qua hạn đặt cọc. Nếu bạn đã chuyển tiền, hãy liên hệ lễ tân để đối chiếu.</p>
      @endif
    @elseif($don->trang_thai === 'cho_coc' && $don->phuong_thuc_coc === 'vnpay_qr' && $don->created_at->copy()->addMinutes((int) config('homestay.het_han_coc_phut'))->isFuture())
      <section class="card card-body mb-3" id="thanh-toan-qr"><h2 class="h5">Thanh toán QR qua VNPay Sandbox</h2><p>Tiền cọc: <strong>{{ number_format($don->tien_coc, 0, ',', '.') }} ₫</strong></p>
      @if(\App\Services\VnPaySandboxService::configured())
        <form method="POST" action="{{ route('payment.vnpay', $don) }}">@csrf<button class="btn btn-success w-100">Mở cổng thanh toán VNPay</button></form>
        <p class="small text-muted mt-2 mb-0">Không mất tiền thật. Chọn hình thức thanh toán trên cổng thử nghiệm. Đơn chỉ được xác nhận khi hệ thống nhận IPN hợp lệ.</p>
      @else<p class="text-muted mb-0">Chưa cấu hình VNPay Sandbox.</p>@endif</section>
    @elseif($don->thanhToanConLai)
      <p class="alert alert-success">Lễ tân đã ghi nhận phần còn lại: {{ number_format($don->thanhToanConLai->so_tien, 0, ',', '.') }} ₫.</p>
    @elseif($don->trang_thai === 'da_nhan_phong' && $don->tienConLai() > 0)
      @include('bookings.transfer', ['tieuDe' => 'Thanh toán phần còn lại', 'soTien' => $don->tienConLai(), 'noiDung' => 'CONLAI ' . $don->ma_don])
    @endif
  </div>
</div>
@endsection
