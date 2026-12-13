@extends('layouts.app')
@section('title', 'Đăng ký — Sóng & Phố Homestay')
@section('content')
<div class="stay-auth-layout">
  <div class="stay-auth-cover" aria-hidden="true">
    <strong>Sóng &amp; Phố Homestay</strong>
    <span>Đà Nẵng và Hội An</span>
  </div>
  <div class="stay-auth-form">
    <form method="POST" action="{{ route('register.store') }}">
      @csrf
      <h1 class="h3 mb-3">Đăng ký tài khoản khách hàng</h1>
      <div class="mb-3">
        <label class="form-label" for="ho_ten">Họ tên</label>
        <input id="ho_ten" name="ho_ten" autocomplete="name" maxlength="120" value="{{ old('ho_ten') }}" class="form-control @error('ho_ten') is-invalid @enderror" required>
        @error('ho_ten')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input id="email" type="email" name="email" autocomplete="email" maxlength="150" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="mb-3">
        <label class="form-label" for="so_dien_thoai">Số điện thoại (không bắt buộc)</label>
        <input id="so_dien_thoai" name="so_dien_thoai" type="tel" autocomplete="tel" maxlength="13" value="{{ old('so_dien_thoai') }}" class="form-control @error('so_dien_thoai') is-invalid @enderror">
        @error('so_dien_thoai')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label" for="password">Mật khẩu (≥ 8 ký tự, có chữ và số)</label>
          <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" class="form-control @error('password') is-invalid @enderror" required>
          @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="password_confirmation">Nhập lại mật khẩu</label>
          <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="72" class="form-control" required>
        </div>
      </div>
      <button class="btn btn-success w-100 fw-semibold">Đăng ký</button>
      <div class="text-center small mt-3">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></div>
    </form>
  </div>
</div>
@endsection
