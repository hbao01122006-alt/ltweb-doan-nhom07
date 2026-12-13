@extends('layouts.app')
@section('title', 'Đặt lại mật khẩu')
@section('content')
<div class="stay-auth-layout">
  <div class="stay-auth-cover" aria-hidden="true">
    <strong>Sóng &amp; Phố Homestay</strong>
    <span>Đà Nẵng và Hội An</span>
  </div>
  <div class="stay-auth-form">
    <form method="POST" action="{{ route('password.update') }}">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <h1 class="h4 mb-3">Đặt lại mật khẩu</h1>
      <label for="email" class="form-label">Email đăng nhập</label>
      <input id="email" name="email" type="email" maxlength="150" autocomplete="email" required class="form-control mb-3" value="{{ old('email', $email) }}">
      @include('auth.new-password-fields')
      <button class="btn btn-success">Lưu mật khẩu mới</button>
    </form>
  </div>
</div>
@endsection
