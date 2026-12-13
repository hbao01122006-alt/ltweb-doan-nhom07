@extends('layouts.app')
@section('title', 'Phòng đã lưu')
@section('content')
<h1 class="h3 mb-3">Phòng đã lưu</h1>
<div class="row g-3 mb-3">
  @forelse($phongs as $phong)
    <div class="col-sm-6 col-lg-4">
      <article class="stay-card h-100">
        @include('rooms.partials.photo', ['room' => $phong])
        <div class="stay-card-body">
        <h2 class="h5">{{ $phong->ten_phong }}</h2>
        <p class="text-muted mb-2">{{ $phong->dia_chi }}</p>
        <p>Giá cơ bản {{ number_format($phong->gia_co_ban, 0, ',', '.') }} ₫/đêm</p>
        <div class="d-flex flex-wrap gap-2 mt-auto">
          @if($phong->dang_mo_ban)
            <a class="btn btn-outline-success btn-sm" href="{{ route('rooms.show', $phong) }}">Xem phòng</a>
          @else
            <span class="align-self-center text-muted small">Đang tạm ngưng nhận khách</span>
          @endif
          <form method="POST" action="{{ route('saved.update', $phong) }}">
            @csrf <input type="hidden" name="luu" value="0">
            <button class="btn btn-outline-secondary btn-sm">Bỏ lưu</button>
          </form>
        </div>
        </div>
      </article>
    </div>
  @empty
    <p>Bạn chưa lưu phòng nào. <a href="{{ route('rooms.index') }}">Xem các phòng đang mở</a>.</p>
  @endforelse
</div>
{{ $phongs->links() }}
@endsection
