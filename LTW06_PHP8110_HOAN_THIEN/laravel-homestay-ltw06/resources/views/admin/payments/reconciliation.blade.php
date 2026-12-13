@extends('layouts.app')
@section('title', 'Đối soát thanh toán — Chủ nhà')
@section('content')
<h1 class="h3 mb-2">Đối soát thanh toán</h1>
<p class="text-muted small mb-3">Các khoản tiền cổng đã báo thành công nhưng <strong>cần hoàn lại cho khách</strong>: thanh toán trùng, tiền về khi đơn đã hủy / hết hạn hoặc hoàn cọc do quản trị hủy đơn.
  Thực hiện hoàn tiền qua đúng kênh đã nhận (VNPay, chuyển khoản hoặc tiền mặt), sau đó ghi nhận ở đây. Trang này không tự chuyển tiền.</p>

<h2 class="h5">Cần hoàn tiền ({{ $canHoan->count() }})</h2>
<table class="table table-sm table-bordered bg-white align-middle">
  <thead class="table-light"><tr><th>Mã giao dịch</th><th>Đơn / Khách</th><th class="text-end">Số tiền</th><th>Thanh toán lúc</th><th>Lý do</th><th style="width:300px">Ghi nhận đã hoàn</th></tr></thead>
  <tbody>
  @forelse($canHoan as $gd)
    <tr>
      <td class="small">{{ $gd->ma_tham_chieu }}<br><span class="text-muted">Mã cổng: {{ $gd->ma_giao_dich_cong ?? '—' }}</span></td>
      <td class="small">{{ $gd->datPhong?->ma_don }}<br>{{ $gd->datPhong?->ten_khach }} · {{ $gd->datPhong?->sdt_khach }}</td>
      <td class="text-end">{{ number_format($gd->so_tien, 0, ',', '.') }} ₫</td>
      <td class="small">{{ $gd->thanh_toan_luc?->format('d/m/Y H:i') }}</td>
      <td class="small">{{ $gd->ly_do_can_hoan }}</td>
      <td>
        <form method="POST" action="{{ route('admin.payments.refunded', $gd) }}" class="d-flex gap-1">
          @csrf @method('PATCH')
          <input name="ghi_chu_hoan_tien" maxlength="255" class="form-control form-control-sm" placeholder="Mã hoàn tiền / ghi chú" required aria-label="Ghi chú hoàn tiền">
          <button class="btn btn-sm btn-success text-nowrap">Đã hoàn</button>
        </form>
      </td>
    </tr>
  @empty
    <tr><td colspan="6" class="text-center text-muted py-3">Không có khoản nào cần hoàn.</td></tr>
  @endforelse
  </tbody>
</table>

@if($daHoan->isNotEmpty())
<h2 class="h5 mt-4">Đã hoàn gần đây</h2>
<table class="table table-sm table-bordered bg-white align-middle small">
  <thead class="table-light"><tr><th>Mã giao dịch</th><th>Đơn</th><th class="text-end">Số tiền</th><th>Hoàn lúc</th><th>Ghi chú</th></tr></thead>
  <tbody>
  @foreach($daHoan as $gd)
    <tr><td>{{ $gd->ma_tham_chieu }}</td><td>{{ $gd->datPhong?->ma_don }}</td><td class="text-end">{{ number_format($gd->so_tien, 0, ',', '.') }} ₫</td><td>{{ $gd->da_hoan_tien_luc->format('d/m/Y H:i') }}</td><td>{{ $gd->ghi_chu_hoan_tien }}</td></tr>
  @endforeach
  </tbody>
</table>
@endif
@endsection
