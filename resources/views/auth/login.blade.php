@extends('layouts.app')
@section('title', 'Đăng nhập — Sóng & Phố Homestay')
@section('content')
<div class="stay-auth-layout">
  <div class="stay-auth-cover" aria-hidden="true">
    <strong>Sóng &amp; Phố Homestay</strong>
    <span>Đà Nẵng và Hội An</span>
  </div>
  <div class="stay-auth-form">
    <form method="POST" action="{{ route('login.attempt') }}">
      <input type="hidden" name="_token" value="{{ csrf_token() }}">
      <h1 class="h3 mb-3">Đăng nhập</h1>
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input id="email" type="email" name="email" maxlength="150" autocomplete="username" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Mật khẩu</label>
        <input id="password" type="password" name="password" autocomplete="current-password" class="form-control" required>
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="nho_toi" id="nho_toi" value="1">
        <label class="form-check-label" for="nho_toi">Ghi nhớ đăng nhập</label>
      </div>
      <button class="btn btn-success w-100 fw-semibold">Đăng nhập</button>
      <div class="text-center small mt-3"><a href="{{ route('password.request') }}">Quên mật khẩu?</a></div>
      <div class="text-center small mt-2">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></div>
    </form>
  </div>
</div>
@endsection
