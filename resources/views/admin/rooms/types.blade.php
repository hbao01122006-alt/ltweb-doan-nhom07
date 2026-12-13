@extends('layouts.app')
@section('title', 'Loại phòng')
@section('content')
<h1 class="h3 mb-3">Loại phòng</h1>
<form class="card card-body mb-4" method="POST" action="{{ route('admin.types.store') }}">
  @csrf
  <h2 class="h5">Thêm loại phòng</h2>
  <label class="form-label" for="new-name">Tên loại</label>
  <input class="form-control mb-2" id="new-name" name="ten" maxlength="80" required>
  <label class="form-label" for="new-description">Mô tả</label>
  <textarea class="form-control mb-3" id="new-description" name="mo_ta" maxlength="1000" rows="2"></textarea>
  <button class="btn btn-success align-self-start">Thêm loại phòng</button>
</form>
<div class="row g-3 mb-3">
  @forelse($types as $type)
    <div class="col-md-6">
      <section class="card card-body h-100">
        <h2 class="h5">{{ $type->ten }} <span class="small text-muted">({{ $type->phongs_count }} phòng)</span></h2>
        <form method="POST" action="{{ route('admin.types.update', $type) }}">
          @csrf @method('PUT')
          <label class="form-label" for="name-{{ $type->id }}">Tên loại</label>
          <input class="form-control mb-2" id="name-{{ $type->id }}" name="ten" maxlength="80" value="{{ $type->ten }}" required>
          <label class="form-label" for="description-{{ $type->id }}">Mô tả</label>
          <textarea class="form-control mb-3" id="description-{{ $type->id }}" name="mo_ta" maxlength="1000" rows="2">{{ $type->mo_ta }}</textarea>
          <button class="btn btn-sm btn-success">Lưu thay đổi</button>
        </form>
        @if($type->phongs_count === 0)
          <form method="POST" class="mt-2" action="{{ route('admin.types.destroy', $type) }}" data-confirm="Xóa loại phòng này?">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger">Xóa loại phòng</button>
          </form>
        @endif
      </section>
    </div>
  @empty
    <p>Chưa có loại phòng.</p>
  @endforelse
</div>
{{ $types->links() }}
@endsection
