@extends('layouts.app')
@section('title', 'Tài khoản của tôi')
@section('content')
<h1 class="h3 mb-4">Tài khoản của tôi</h1>
<div class="row g-3">
  <div class="col-md-6">
    <form class="card card-body shadow-sm h-100" method="POST" action="{{ route('account.update') }}">
      @csrf @method('PATCH')
      <h2 class="h5 mb-3">Thông tin cá nhân</h2>
      <p class="text-break"><span class="text-muted">Email đăng nhập</span><br>{{ auth()->user()->email }}</p>
      <label for="ho_ten" class="form-label">Họ và tên</label>
      <input id="ho_ten" name="ho_ten" autocomplete="name" maxlength="120" required class="form-control mb-3" value="{{ old('ho_ten', auth()->user()->ho_ten) }}">
      <label for="so_dien_thoai" class="form-label">Số điện thoại</label>
      <input id="so_dien_thoai" name="so_dien_thoai" type="tel" autocomplete="tel" maxlength="13" class="form-control mb-3" value="{{ old('so_dien_thoai', auth()->user()->so_dien_thoai) }}">
      <button class="btn btn-success align-self-start">Lưu hồ sơ</button>
    </form>
  </div>
  <div class="col-md-6">
    <form class="card card-body shadow-sm h-100" method="POST" action="{{ route('account.password') }}">
      @csrf @method('PUT')
      <h2 class="h5 mb-3">Đổi mật khẩu</h2>
      <label for="current_password" class="form-label">Mật khẩu hiện tại</label>
      <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="form-control mb-3">
      @include('auth.new-password-fields')
      <button class="btn btn-success align-self-start">Đổi mật khẩu</button>
    </form>
  </div>
</div>
@endsection
