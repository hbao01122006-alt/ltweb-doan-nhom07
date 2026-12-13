@extends('layouts.app')
@section('content')
<h1 class="h3 mb-3">Đơn đặt phòng của tôi</h1>
<form method="GET" class="row g-2 align-items-end mb-3">
  <div class="col-sm-5"><label for="ma_don" class="form-label">Mã đơn</label><input id="ma_don" name="ma_don" maxlength="24" class="form-control" value="{{ $filters['ma_don'] ?? '' }}"></div>
  <div class="col-sm-5"><label for="trang_thai" class="form-label">Trạng thái</label><select id="trang_thai" name="trang_thai" class="form-select"><option value="">Tất cả</option>@foreach(\App\Models\DatPhong::NHAN_TRANG_THAI as $key => $label)<option value="{{ $key }}" @selected(($filters['trang_thai'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
  <div class="col-sm-2"><button class="btn btn-success">Lọc đơn</button></div>
</form>
@forelse($dons as $don)
  @php $ct = $don->chiTiet->first(); @endphp
  <div class="card mb-3 shadow-sm">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
          <div class="fw-bold">#{{ $don->ma_don }} — <span class="badge bg-{{ $don->mau_trang_thai }}">{{ $don->nhan_trang_thai }}</span></div>
          @if($ct)<div>{{ $ct->phong->ten_phong }} · {{ $ct->ngay_nhan }} → {{ $ct->ngay_tra }} ({{ $ct->so_dem }} đêm)</div>@endif
          <div>Tổng: <strong>{{ number_format($don->tong_tien, 0, ',', '.') }} ₫</strong>
            @if($don->tien_giam > 0)<span class="text-success small">(đã giảm {{ number_format($don->tien_giam, 0, ',', '.') }} ₫)</span>@endif
            · Cọc 30%: <strong>{{ number_format($don->tien_coc, 0, ',', '.') }} ₫</strong></div>
          @if($don->trang_thai === 'cho_coc')
            <div class="small text-muted">Giữ phòng đến {{ $don->created_at->copy()->addMinutes(config('homestay.het_han_coc_phut'))->format('H:i d/m') }}, quá giờ đơn tự hủy.</div>
          @endif
          @if($don->trang_thai === 'da_huy')
            <div class="small text-muted">{{ $don->ly_do_huy }} · Hoàn cọc: {{ number_format($don->tien_hoan_coc, 0, ',', '.') }} ₫</div>
          @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
          <a href="{{ route('bookings.show', $don) }}" class="btn btn-outline-success btn-sm">Chi tiết đơn</a>
          @if($don->trang_thai === 'cho_coc' && $don->phuong_thuc_coc === 'vnpay_qr' && \App\Services\VnPaySandboxService::configured() && $don->created_at->copy()->addMinutes((int) config('homestay.het_han_coc_phut'))->isFuture())
            <form method="POST" action="{{ route('payment.vnpay', $don) }}">@csrf<button class="btn btn-success btn-sm">Thanh toán VNPay Sandbox</button></form>
          @endif
          @if(($don->trang_thai === 'cho_coc' && in_array($don->phuong_thuc_coc, ['tai_quay','momo_qr'], true) && $don->created_at->copy()->addMinutes((int) config('homestay.het_han_coc_phut'))->isFuture()) || $don->trang_thai === 'da_nhan_phong')
            <a class="btn btn-success btn-sm" href="{{ route('bookings.show', $don) }}#thanh-toan-qr">{{ $don->trang_thai === 'cho_coc' && $don->phuong_thuc_coc === 'momo_qr' ? 'Thanh toán MoMo QR' : 'Thanh toán / QR' }}</a>
          @endif
          @if($don->trang_thai !== 'da_huy')
            <a href="{{ route('bookings.ical', $don) }}" class="btn btn-outline-secondary btn-sm">Xuất .ics</a>
          @endif
          @if(in_array($don->trang_thai, ['cho_coc', 'da_xac_nhan']))
            <form method="POST" action="{{ route('bookings.cancel', $don) }}" data-confirm="Hủy đơn {{ $don->ma_don }}? Tiền hoàn cọc tính theo chính sách hủy.">@csrf<button class="btn btn-outline-danger btn-sm">Hủy phòng</button></form>
          @endif
        </div>
      </div>

      @if($don->trang_thai === 'da_tra_phong')
        <hr>
        @include('bookings.review-form', ['review' => $daDanhGia[$don->id] ?? null])
      @endif
    </div>
  </div>
@empty
  <div class="alert alert-info">Không có đơn đặt phòng phù hợp. <a href="{{ route('rooms.index') }}">Tìm phòng ngay</a>.</div>
@endforelse
{{ $dons->links() }}
@endsection
