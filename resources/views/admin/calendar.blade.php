@extends('layouts.app')
@section('title', 'Lịch phòng — Chủ nhà')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <form method="GET" class="d-flex gap-2 align-items-end flex-wrap">
    <div>
      <label class="form-label small mb-0" for="phong_id">Phòng</label>
      <select id="phong_id" name="phong_id" class="form-select form-select-sm" onchange="this.form.submit()">
        @foreach($phongs as $p)<option value="{{ $p->id }}" @selected($p->id === $phong->id)>{{ $p->ma_phong }} — {{ $p->ten_phong }}</option>@endforeach
      </select>
    </div>
    <div>
      <label class="form-label small mb-0" for="thang">Tháng</label>
      <input id="thang" type="month" name="thang" value="{{ $lich['thang'] }}" class="form-control form-control-sm" onchange="this.form.submit()">
    </div>
  </form>
  <div class="btn-group">
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.calendar', ['phong_id' => $phong->id, 'thang' => $lich['thang_truoc']]) }}">&laquo; {{ $lich['thang_truoc'] }}</a>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.calendar', ['phong_id' => $phong->id, 'thang' => $lich['thang_sau']]) }}">{{ $lich['thang_sau'] }} &raquo;</a>
  </div>
</div>

<h5>{{ $phong->ten_phong }} — tháng {{ $lich['thang'] }}</h5>
<div class="small mb-2">
  <span class="badge bg-success">Trống</span>
  <span class="badge bg-primary">Có khách</span>
  <span class="badge bg-warning text-dark">Chờ cọc</span>
  <span class="badge bg-secondary">Đóng phòng</span>
</div>
<div class="table-responsive">
<table class="table table-bordered bg-white" style="table-layout:fixed;min-width:760px">
  <thead class="table-light text-center"><tr><th>T2</th><th>T3</th><th>T4</th><th>T5</th><th>T6</th><th>T7</th><th>CN</th></tr></thead>
  <tbody>
  @foreach($lich['tuan'] as $tuan)
    <tr>
    @foreach($tuan as $o)
      @if($o === null)
        <td class="bg-light"></td>
      @else
        @php
          $nen = match ($o['trang_thai']) {
            'dat'  => ($o['don']->trang_thai === 'cho_coc') ? 'bg-warning-subtle' : 'bg-primary-subtle',
            'dong' => 'bg-secondary-subtle',
            default => 'bg-success-subtle',
          };
        @endphp
        <td class="{{ $nen }} p-1 align-top" style="height:98px;font-size:.78rem">
          <div class="d-flex justify-content-between">
            <strong class="{{ $o['hom_nay'] ? 'text-danger' : '' }}">{{ $o['so'] }}</strong>
            @if($o['gia'])<span class="text-muted">{{ number_format($o['gia'] / 1000) }}k</span>@endif
          </div>
          @if($o['trang_thai'] === 'dat')
            <div class="text-truncate" title="{{ $o['don']->ten_khach }}">{{ $o['don']->ten_khach }}</div>
            <div class="text-muted text-truncate">{{ $o['don']->ma_don }}</div>
            @if($o['nhan_phong'] ?? false)<span class="badge bg-dark">nhận</span>@endif
          @elseif($o['trang_thai'] === 'dong')
            <div class="text-truncate" title="{{ $o['dong']->ly_do }}">🔧 {{ $o['dong']->ly_do }}</div>
          @elseif($o['loai_gia'] && !in_array($o['loai_gia'], ['Ngày thường']))
            <div class="text-muted">{{ $o['loai_gia'] }}</div>
          @endif
          @if($o['tra_phong'])<div class="text-muted">↩ trả: {{ $o['tra_phong']->ten_khach }}</div>@endif
        </td>
      @endif
    @endforeach
    </tr>
  @endforeach
  </tbody>
</table>
</div>

<div class="row g-4 mt-1">
  <div class="col-lg-6">
    <form method="POST" action="{{ route('admin.closure.store') }}" class="card card-body shadow-sm">
      @csrf
      <input type="hidden" name="phong_id" value="{{ $phong->id }}">
      <h6>Đóng phòng để sửa chữa</h6>
      @error('dong_phong')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
      <div class="row g-2">
        <div class="col-6"><label class="form-label small mb-0">Từ ngày (đêm đầu tiên đóng)</label><input type="date" name="tu_ngay" value="{{ old('tu_ngay') }}" min="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
        <div class="col-6"><label class="form-label small mb-0">Mở lại vào ngày</label><input type="date" name="den_ngay" value="{{ old('den_ngay') }}" class="form-control form-control-sm" required></div>
        <div class="col-12"><label class="form-label small mb-0">Lý do</label><input name="ly_do" value="{{ old('ly_do') }}" class="form-control form-control-sm" maxlength="255" required></div>
        <div class="col-12"><button class="btn btn-sm btn-secondary">Đóng phòng</button></div>
      </div>
      <div class="small text-muted mt-2">Không đóng được nếu khoảng ngày đang có đơn còn hiệu lực — hệ thống sẽ liệt kê các đơn cần xử lý trước.</div>
    </form>
  </div>
  <div class="col-lg-6">
    <h6>Lịch đóng phòng trong tháng</h6>
    @forelse($lich['dong'] as $d)
      <div class="d-flex justify-content-between align-items-center border-bottom py-1 small">
        <div>{{ $d->tu_ngay }} → {{ $d->den_ngay }} · {{ $d->ly_do }}</div>
        <form method="POST" action="{{ route('admin.closure.destroy', $d) }}" data-confirm="Mở lại phòng cho khoảng ngày này?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0">Mở lại</button></form>
      </div>
    @empty
      <p class="text-muted small">Không có lịch đóng phòng trong tháng này.</p>
    @endforelse
  </div>
</div>
@endsection
