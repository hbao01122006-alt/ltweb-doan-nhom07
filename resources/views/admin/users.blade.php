@extends('layouts.app')
@section('title', 'Quản lý tài khoản')
@section('content')
<h1 class="h3">Quản lý tài khoản</h1>
@php($roles = ['khach_hang' => 'Khách hàng', 'le_tan' => 'Lễ tân', 'quan_tri' => 'Quản trị viên'])
<form method="GET" class="row g-2 align-items-end mb-3">
  <div class="col-md-4"><label for="q" class="form-label">Tên hoặc email</label><input id="q" name="q" maxlength="120" class="form-control" value="{{ $filters['q'] ?? '' }}"></div>
  <div class="col-md-3"><label for="vai_tro" class="form-label">Vai trò</label><select id="vai_tro" name="vai_tro" class="form-select"><option value="">Tất cả</option>@foreach($roles as $key => $name)<option value="{{ $key }}" @selected(($filters['vai_tro'] ?? '') === $key)>{{ $name }}</option>@endforeach</select></div>
  <div class="col-md-3"><label for="hoat_dong" class="form-label">Trạng thái</label><select id="hoat_dong" name="hoat_dong" class="form-select"><option value="">Tất cả</option><option value="1" @selected(($filters['hoat_dong'] ?? '') === '1')>Hoạt động</option><option value="0" @selected(($filters['hoat_dong'] ?? '') === '0')>Đã khóa</option></select></div>
  <div class="col-md-2"><button class="btn btn-success">Tìm tài khoản</button></div>
</form>
<div class="table-responsive bg-white mb-3">
  <table class="table align-middle mb-0">
    <thead><tr><th scope="col">Họ tên và email</th><th scope="col">Vai trò</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
    <tbody>
      @forelse($users as $user)
        <tr>
          <td class="text-break">{{ $user->ho_ten }}<br><span class="text-muted small">{{ $user->email }}</span></td>
          <td>{{ $roles[$user->vai_tro] }}</td>
          <td>{{ $user->dang_hoat_dong ? 'Hoạt động' : 'Đã khóa' }}</td>
          <td>
            @if($user->vai_tro !== 'quan_tri')
              <form method="POST" action="{{ route('admin.users.update', $user) }}" data-confirm="{{ $user->dang_hoat_dong ? 'Khóa tài khoản này?' : 'Mở khóa tài khoản này?' }}">
                @csrf @method('PATCH')
                <input type="hidden" name="dang_hoat_dong" value="{{ $user->dang_hoat_dong ? 0 : 1 }}">
                <button class="btn btn-sm btn-outline-{{ $user->dang_hoat_dong ? 'danger' : 'success' }}">{{ $user->dang_hoat_dong ? 'Khóa' : 'Mở khóa' }}</button>
              </form>
            @else
              <span class="text-muted">—</span>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="4">Không có tài khoản phù hợp.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $users->links() }}
@endsection
