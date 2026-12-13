@extends('layouts.app')
@section('title', 'Quên mật khẩu')
@section('content')
<div class="stay-auth-layout">
  <div class="stay-auth-cover" aria-hidden="true">
    <strong>Sóng &amp; Phố Homestay</strong>
    <span>Đà Nẵng và Hội An</span>
  </div>
  <div class="stay-auth-form">
    <form method="POST" action="{{ route('password.email') }}">
      @csrf
      <h1 class="h4">Quên mật khẩu</h1>
      <p class="text-muted">Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu.</p>
      <label for="email" class="form-label">Email đăng nhập</label>
      <input id="email" name="email" type="email" maxlength="150" autocomplete="email" required class="form-control mb-3" value="{{ old('email') }}">
      <button class="btn btn-success">Gửi liên kết</button>
      <a class="mt-3" href="{{ route('login') }}">Quay lại đăng nhập</a>
    </form>
  </div>
</div>
@endsection
