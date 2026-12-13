@extends('layouts.app')
@section('title', 'Tiện nghi — Chủ nhà')
@section('content')
<h1 class="h3 mb-3">Danh mục tiện nghi</h1>
<form method="POST" action="{{ route('admin.amenities.store') }}" class="row g-2 mb-3">
  @csrf
  <div class="col-md-5"><input name="ten" value="{{ old('ten') }}" maxlength="80" class="form-control form-control-sm" placeholder="Tên tiện nghi mới, ví dụ: Bếp riêng" required></div>
  <div class="col-auto"><button class="btn btn-sm btn-success">Thêm</button></div>
</form>

<table class="table table-sm table-bordered bg-white align-middle" style="max-width:720px">
  <thead class="table-light"><tr><th>Tên tiện nghi</th><th class="text-center">Số phòng</th><th style="width:210px"></th></tr></thead>
  <tbody>
  @foreach($tienNghis as $tn)
    <tr>
      <td>
        <form method="POST" action="{{ route('admin.amenities.update', $tn) }}" class="d-flex gap-1">
          @csrf @method('PUT')
          <input name="ten" value="{{ $tn->ten }}" maxlength="80" class="form-control form-control-sm" required aria-label="Tên tiện nghi">
          <button class="btn btn-sm btn-outline-primary py-0">Lưu</button>
        </form>
      </td>
      <td class="text-center">{{ $tn->phongs_count }}</td>
      <td>
        <form method="POST" action="{{ route('admin.amenities.destroy', $tn) }}" data-confirm="Xóa tiện nghi này? Nó sẽ được gỡ khỏi {{ $tn->phongs_count }} phòng.">
          @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0">Xóa</button>
        </form>
      </td>
    </tr>
  @endforeach
  </tbody>
</table>
@endsection
