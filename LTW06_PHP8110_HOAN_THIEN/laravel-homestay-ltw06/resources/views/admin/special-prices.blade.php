@extends('layouts.app')
@section('title', 'Giá ngày lễ — Chủ nhà')
@section('content')
<div class="row g-4">
  <div class="col-lg-5">
    <form method="POST" action="{{ route('admin.special_price.store') }}" class="card card-body shadow-sm">
      @csrf
      <h6>Thêm / cập nhật giá ngày lễ</h6>
      <div class="mb-2"><label class="form-label small mb-0">Áp dụng cho</label>
        <select name="phong_id" class="form-select form-select-sm">
          <option value="">Toàn bộ phòng</option>
          @foreach($phongs as $p)<option value="{{ $p->id }}" @selected(old('phong_id') == $p->id)>{{ $p->ma_phong }} — {{ $p->ten_phong }}</option>@endforeach
        </select></div>
      <div class="row g-2 mb-2">
        <div class="col-6"><label class="form-label small mb-0">Từ ngày</label><input type="date" name="tu_ngay" value="{{ old('tu_ngay') }}" class="form-control form-control-sm" required></div>
        <div class="col-6"><label class="form-label small mb-0">Đến ngày (nếu nhiều ngày)</label><input type="date" name="den_ngay" value="{{ old('den_ngay') }}" class="form-control form-control-sm"></div>
      </div>
      <div class="mb-2"><label class="form-label small mb-0">Tên dịp</label><input name="ten_dip" value="{{ old('ten_dip') }}" class="form-control form-control-sm" maxlength="120" required></div>
      <div class="row g-2 mb-2">
        <div class="col-6"><label class="form-label small mb-0">Hệ số × giá cơ bản</label><input type="number" step="0.01" name="he_so" value="{{ old('he_so') }}" class="form-control form-control-sm" placeholder="1.50"></div>
        <div class="col-6"><label class="form-label small mb-0">hoặc giá cố định (₫)</label><input type="number" name="gia_co_dinh" value="{{ old('gia_co_dinh') }}" class="form-control form-control-sm"></div>
      </div>
      <button class="btn btn-sm btn-success">Lưu</button>
      <div class="small text-muted mt-2">Giá riêng của phòng được ưu tiên hơn giá chung toàn chuỗi. Đơn đã đặt giữ nguyên giá đã lưu.</div>
    </form>
  </div>
  <div class="col-lg-7">
    <table class="table table-sm table-bordered bg-white align-middle">
      <thead class="table-light"><tr><th>Ngày</th><th>Dịp</th><th>Phạm vi</th><th>Giá</th><th></th></tr></thead>
      <tbody>
      @forelse($gias as $g)
        <tr>
          <td>{{ $g->ngay }}</td><td>{{ $g->ten_dip }}</td><td>{{ $g->phong?->ma_phong ?? 'Tất cả' }}</td>
          <td>{{ $g->gia_co_dinh ? number_format($g->gia_co_dinh, 0, ',', '.') . ' ₫' : '× ' . rtrim(rtrim((string) $g->he_so, '0'), '.') }}</td>
          <td><form method="POST" action="{{ route('admin.special_price.destroy', $g) }}" data-confirm="Xóa giá ngày này?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0">Xóa</button></form></td>
        </tr>
      @empty
        <tr><td colspan="5" class="text-center text-muted">Chưa có giá đặc biệt sắp tới.</td></tr>
      @endforelse
      </tbody>
    </table>
    {{ $gias->links() }}
  </div>
</div>
@endsection
