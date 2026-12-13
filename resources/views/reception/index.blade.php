@extends('layouts.app')
@section('title', 'Quầy lễ tân — Sóng & Phố Homestay')
@section('content')
<h1 class="h3 mb-3">Quầy lễ tân — nhận phòng &amp; trả phòng</h1>

<ul class="nav nav-pills mb-3 flex-wrap gap-1">
  @foreach($tabs as $key => $nhan)
    <li class="nav-item"><a class="nav-link {{ $tab === $key ? 'active bg-success' : '' }}" href="{{ route('reception.index', ['tab' => $key, 'q' => $q ?: null]) }}">{{ $nhan }}</a></li>
  @endforeach
</ul>

<form method="GET" class="row g-2 mb-3">
  <input type="hidden" name="tab" value="{{ $tab }}">
  <div class="col-md-5"><input name="q" value="{{ $q }}" class="form-control" placeholder="Tìm theo mã đơn, tên khách, số điện thoại"></div>
  <div class="col-auto"><button class="btn btn-outline-success">Tìm</button></div>
</form>

<div class="table-responsive">
<table class="table table-sm table-bordered align-middle bg-white">
  <thead class="table-light">
    <tr><th>Mã đơn</th><th>Khách</th><th>Phòng</th><th>Nhận → Trả</th><th class="text-end">Tổng / Cọc</th><th>Trạng thái</th><th style="width:190px">Thao tác</th></tr>
  </thead>
  <tbody>
  @forelse($dons as $don)
    @php $ct = $don->chiTiet->first(); @endphp
    <tr>
      <td class="fw-semibold">{{ $don->ma_don }}</td>
      <td>{{ $don->ten_khach }}<div class="small text-muted">{{ $don->sdt_khach }} · {{ $don->so_khach }} khách</div></td>
      <td>{{ $ct?->phong?->ten_phong }}</td>
      <td>
        {{ $ct?->ngay_nhan }} → {{ $ct?->ngay_tra }}
        @if($ct && $ct->ngay_nhan <= $homNay && $don->trang_thai === 'da_xac_nhan')<span class="badge bg-warning text-dark">đến hạn nhận</span>@endif
        @if($ct && $ct->ngay_tra <= $homNay && $don->trang_thai === 'da_nhan_phong')<span class="badge bg-warning text-dark">đến hạn trả</span>@endif
      </td>
      <td class="text-end">{{ number_format($don->tong_tien, 0, ',', '.') }} ₫<div class="small text-muted">cọc {{ number_format($don->tien_coc, 0, ',', '.') }} ₫ ({{ $don->nhan_phuong_thuc_coc }})</div></td>
      <td><span class="badge bg-{{ $don->mau_trang_thai }}">{{ $don->nhan_trang_thai }}</span></td>
      <td>
        @php
          $buoc = ['cho_coc' => ['da_xac_nhan', 'Xác nhận đã nhận cọc'], 'da_xac_nhan' => ['da_nhan_phong', 'Nhận phòng (check-in)'], 'da_nhan_phong' => ['da_tra_phong', 'Trả phòng (check-out)']][$don->trang_thai] ?? null;
        @endphp
        @if($buoc && ($don->trang_thai !== 'cho_coc' || ($don->phuong_thuc_coc === 'tai_quay' || ($don->phuong_thuc_coc === 'momo_qr' && \App\Support\MomoQr::manualAllowed()))))
          <form method="POST" action="{{ route('reception.status', $don) }}" data-confirm="{{ $buoc[1] }} — đơn {{ $don->ma_don }}?{{ $buoc[0] === 'da_tra_phong' && !$don->thanhToanConLai && $don->tienConLai() > 0 ? ' Hệ thống chưa ghi nhận phần tiền còn lại.' : '' }}">
            @csrf @method('PATCH')
            <input type="hidden" name="trang_thai" value="{{ $buoc[0] }}">
            @if($buoc[0] === 'da_xac_nhan')
              @include('reception.payment-method', ['label' => 'Cách đã nhận cọc', 'isDeposit' => true])
            @endif
            <button class="btn btn-sm btn-success w-100">{{ $buoc[1] }}</button>
          </form>
        @else
          <span class="text-muted small">{{ $don->trang_thai === 'cho_coc' ? 'Chờ xác nhận từ cổng' : '—' }}</span>
        @endif
        @if($don->thanhToanConLai)
          <div class="small text-success mt-2">Đã thu phần còn lại</div>
        @elseif($don->trang_thai === 'da_nhan_phong' && $don->tienConLai() > 0)
          <form class="mt-2" method="POST" action="{{ route('reception.balance', $don) }}" data-confirm="Xác nhận đã nhận đủ phần còn lại của đơn {{ $don->ma_don }}?">
            @csrf
            <div class="small mb-1">Còn thu {{ number_format($don->tienConLai(), 0, ',', '.') }} ₫</div>
            @include('reception.payment-method', ['label' => 'Cách đã thu phần còn lại', 'isDeposit' => false])
            <button class="btn btn-sm btn-outline-success w-100">Ghi nhận đã thu</button>
          </form>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="7" class="text-center text-muted py-4">Không có đơn nào.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
{{ $dons->links() }}
@endsection
