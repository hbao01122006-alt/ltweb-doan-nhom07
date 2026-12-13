@extends('layouts.app')
@section('title', 'Thống kê — Chủ nhà')
@section('content')
<div class="admin-page-heading"><div><div class="admin-kicker">TỔNG QUAN HOẠT ĐỘNG</div><h1>Bảng điều khiển</h1><p>Xin chào, {{ auth()->user()->ho_ten }}. Theo dõi và vận hành homestay tại một nơi.</p></div><a class="btn btn-success" href="{{ route('admin.bookings.index') }}">Quản lý đơn hàng →</a></div>
<div class="admin-kpis mb-4">
 @foreach([['Tổng đơn khách hàng',$counts->sum(),'admin.bookings.index',[],'▤'],['Đang chờ cọc',$counts->get('cho_coc',0),'admin.bookings.index',['status'=>'cho_coc'],'◷'],['Đang lưu trú',$counts->get('da_nhan_phong',0),'admin.bookings.index',['status'=>'da_nhan_phong'],'⌂'],['Hỗ trợ chưa hoàn tất',$pendingSupport,'admin.support.index',[],'✉'],['Ưu đãi hiệu lực',$activeCoupons,'admin.coupons.index',[],'%'],['Đơn đã hủy',$counts->get('da_huy',0),'admin.bookings.index',['status'=>'da_huy'],'×']] as [$label,$value,$route,$params,$icon])
 <a class="admin-kpi" href="{{ route($route,$params) }}"><span class="admin-kpi-icon">{{ $icon }}</span><small>{{ $label }}</small><strong>{{ number_format($value) }}</strong><span class="admin-kpi-link">Xem chi tiết →</span></a>
 @endforeach
</div>
<div class="card card-body mb-4"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Đơn hàng gần đây</h2><a href="{{ route('admin.bookings.index') }}">Xem tất cả →</a></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày tạo</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead><tbody>@forelse($recentOrders as $order)<tr><td><a href="{{ route('admin.bookings.show',$order) }}">{{ $order->ma_don }}</a></td><td>{{ $order->ten_khach }}</td><td>{{ $order->created_at->format('d/m/Y H:i') }}</td><td>{{ number_format($order->tong_tien,0,',','.') }} ₫</td><td><span class="badge bg-{{ $order->mau_trang_thai }}">{{ $order->nhan_trang_thai }}</span></td></tr>@empty<tr><td colspan="5">Chưa có đơn.</td></tr>@endforelse</tbody></table></div></div>
<h2 class="h4 mb-3">Công suất phòng và doanh thu</h2><p class="text-muted small">Chỉ số bên dưới tính theo khoảng ngày đã chọn; các thẻ tổng quan ở trên tính toàn hệ thống.</p>
<form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap gap-2 align-items-end mb-4">
  <div>
    <label class="form-label" for="tu_ngay">Từ ngày</label>
    <input id="tu_ngay" type="date" name="tu_ngay" value="{{ old('tu_ngay', $tuNgay) }}" min="2020-01-01" max="2100-12-31" required class="form-control">
  </div>
  <div>
    <label class="form-label" for="den_ngay">Đến hết ngày</label>
    <input id="den_ngay" type="date" name="den_ngay" value="{{ old('den_ngay', $denNgay) }}" min="2020-01-01" max="2100-12-31" required class="form-control">
  </div>
  <button class="btn btn-success">Xem thống kê</button>
  <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Năm hiện tại</a>
  <button type="submit" class="btn btn-outline-success" formaction="{{ route('admin.stats.export') }}">↓ Xuất Excel (.xlsx)</button>
</form>

<div class="row g-3 mb-4">
  <div class="col-md-3"><div class="card card-body"><h2 class="h6">Doanh thu (theo đêm ở)</h2><div class="fs-4 fw-bold text-success">{{ number_format($tong['doanh_thu'], 0, ',', '.') }} ₫</div></div></div>
  <div class="col-md-3"><div class="card card-body"><h2 class="h6">Đêm đã bán</h2><div class="fs-4 fw-bold">{{ number_format($tong['dem_ban']) }}</div></div></div>
  <div class="col-md-3"><div class="card card-body"><h2 class="h6">Công suất bình quân</h2><div class="fs-4 fw-bold">{{ $tong['cong_suat'] }}%</div></div></div>
  <div class="col-md-3"><div class="card card-body"><h2 class="h6">Phòng đang mở bán</h2><div class="fs-4 fw-bold">{{ $tong['so_phong'] }}</div></div></div>
</div>

<div class="card card-body shadow-sm mb-4"><div class="stay-chart"><canvas id="chart" role="img" aria-label="Biểu đồ doanh thu và công suất phòng theo tháng"></canvas></div></div>

<div class="table-responsive">
<table class="table table-sm table-bordered bg-white text-end align-middle">
  <thead class="table-light"><tr><th class="text-start">Tháng</th><th>Đơn</th><th>Đêm bán (tất cả)</th><th>Đêm bán (phòng mở bán)</th><th>Đêm khả dụng</th><th>Công suất</th><th>Doanh thu</th></tr></thead>
  <tbody>
    @foreach($thang as $t)
      <tr><td class="text-start">{{ $t['thang'] }}</td><td>{{ $t['so_don'] }}</td><td>{{ $t['dem_ban'] }}</td><td>{{ $t['dem_ban_cong_suat'] }}</td><td>{{ $t['dem_kha_dung'] }}</td><td>{{ $t['cong_suat'] }}%</td><td>{{ number_format($t['doanh_thu'], 0, ',', '.') }} ₫</td></tr>
    @endforeach
  </tbody>
</table>
</div>
<p class="small text-muted">Tính theo tháng của đêm lưu trú; gồm đơn đã xác nhận, đã nhận phòng và đã trả phòng (đơn chờ cọc và đơn đã hủy không tính). Công suất chỉ xét nhóm phòng đang mở bán tại thời điểm lập báo cáo: đêm bán của nhóm này / (số phòng mở bán × số ngày − số đêm đóng phòng không trùng lặp). Doanh thu và tổng đêm bán vẫn giữ lịch sử phòng ngừng bán. Chưa lưu lịch sử bật/tắt mở bán nên không tái dựng được công suất lịch sử chính xác theo từng ngày. Doanh thu đã trừ mã giảm giá.</p>
@push('scripts')
<script src="{{ asset('assets/vendor/chart.umd.js') }}"></script>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
new Chart(document.getElementById('chart'), {
  data: {
    labels: @json(collect($thang)->pluck('thang')),
    datasets: [
      { type: 'bar',  label: 'Doanh thu (VNĐ)', data: @json(collect($thang)->pluck('doanh_thu')), backgroundColor: '#08796f', yAxisID: 'y' },
      { type: 'line', label: 'Công suất (%)',   data: @json(collect($thang)->pluck('cong_suat')), borderColor: '#fd7e14', backgroundColor: '#fd7e14', yAxisID: 'y1' }
    ]
  },
  options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, position: 'left' }, y1: { beginAtZero: true, suggestedMax: Math.min(100,Math.max(5,Math.ceil(Math.max(...@json(collect($thang)->pluck('cong_suat')))/5)*5)), position: 'right', grid: { drawOnChartArea: false } } } }
});
</script>
@endpush
@endsection
