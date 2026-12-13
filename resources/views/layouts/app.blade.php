<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Sóng & Phố Homestay | Đà Nẵng – Hội An')</title>
  <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/stay.css') }}">
  <link rel="stylesheet" href="{{ asset('css/stay-extras.css') }}">
  <link rel="stylesheet" href="{{ asset('css/operations.css').'?v=depositfix20261213' }}">
  @stack('styles')
</head>
@php($adminLayout = request()->routeIs('admin.*') && auth()->check() && auth()->user()->vai_tro === 'quan_tri')
<body class="@yield('body-class', 'stay-site') {{ $adminLayout ? 'admin-site' : '' }}">
<a class="stay-skip" href="#noi-dung">Đến nội dung chính</a>
@if($adminLayout)
<div class="admin-layout"><aside class="admin-sidebar" id="admin-sidebar">@include('partials.admin-nav')</aside><div class="admin-workspace">
<header class="admin-topbar"><div class="d-flex align-items-center gap-2"><button class="btn btn-sm btn-outline-secondary admin-menu-toggle" type="button" data-admin-menu aria-controls="admin-sidebar" aria-expanded="false">☰ Menu</button><strong>Trung tâm điều hành</strong></div><div class="d-flex gap-3 align-items-center"><span class="small text-muted admin-date">{{ now()->format('d/m/Y') }}</span><a class="btn btn-sm btn-outline-success" href="{{ route('rooms.index') }}">Xem website ↗</a></div></header>
@else
<header class="stay-header">
  <nav class="navbar navbar-expand-lg stay-shell" aria-label="Điều hướng chính">
    <a class="stay-brand" href="{{ route('rooms.index') }}" aria-label="Sóng và Phố Homestay, trang chủ">
      <span class="stay-mark" aria-hidden="true">S<span>&amp;</span>P</span>
      <span><strong>Sóng &amp; Phố</strong><small>HOMESTAY</small></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#stay-nav"
            aria-controls="stay-nav" aria-expanded="false" aria-label="Mở menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="stay-nav">
      <div class="ms-auto stay-nav-links">
        <a class="stay-nav-link" href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#tim-phong">Tìm phòng</a>
        <a class="stay-nav-link" href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#gioi-thieu">Giới thiệu</a>
        <a class="stay-nav-link" href="{{ request()->routeIs('rooms.index') ? '' : route('rooms.index') }}#uu-dai">Ưu đãi</a>
        <a class="stay-nav-link" href="{{ route('support.index') }}">Hỗ trợ</a>
        @auth
          @if(auth()->user()->vai_tro === 'quan_tri')<a class="stay-nav-link" href="{{ route('admin.bookings.index') }}">Đơn khách hàng</a>@else<a class="stay-nav-link" href="{{ route('bookings.mine') }}">Đơn của tôi</a>@endif
          <a class="stay-nav-link" href="{{ route('saved.index') }}">Phòng đã lưu</a>
          @if(in_array(auth()->user()->vai_tro, ['le_tan', 'quan_tri'], true))
            <a class="stay-nav-link" href="{{ route('reception.index') }}">Lễ tân</a>
          @endif
          @if(auth()->user()->vai_tro === 'quan_tri')
            <a class="stay-nav-link" href="{{ route('admin.dashboard') }}">Quản trị</a>
          @endif
          <a class="stay-nav-link" href="{{ route('account.edit') }}">Tài khoản</a>
          <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-success btn-sm">Đăng xuất</button></form>
        @else
          <a class="stay-nav-link" href="{{ route('login') }}">Đăng nhập</a>
          <a class="btn btn-success btn-sm stay-nav-cta" href="{{ route('register') }}">Đăng ký</a>
        @endauth
      </div>
    </div>
  </nav>
</header>
@endif
<main id="noi-dung" class="{{ $adminLayout ? 'admin-content' : '' }} @yield('main-class', 'stay-shell stay-content')" tabindex="-1">
  @if(session('success') || session('error') || $errors->any())
    <div class="@yield('notice-class', 'stay-notices')">
      @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
      @if($errors->any())
        <div class="alert alert-danger" role="alert">
          @if($errors->count() === 1) {{ $errors->first() }}
          @else <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          @endif
        </div>
      @endif
    </div>
  @endif
  @yield('content')
</main>
@if($adminLayout)</div></div>@else
@include('partials.footer')
@include('partials.support-widget')
@endif
<script src="{{ asset('assets/vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/stay-dates.js') }}"></script>
<script src="{{ asset('js/site-actions.js') }}"></script>
<script src="{{ asset('js/stay-extras.js') }}"></script>
<script src="{{ asset('js/operations.js').'?v=depositfix20261213' }}"></script>
@stack('scripts')
</body>
</html>
