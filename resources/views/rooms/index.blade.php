@extends('layouts.app')
@section('main-class', 'stay-home')
@section('notice-class', 'stay-shell stay-notices stay-home-notices')
@section('content')
<div class="stay-shell">
  <form id="tim-phong" method="GET" action="{{ route('rooms.index') }}#phong-trong" class="stay-search" aria-label="Tìm phòng theo ngày">
<section class="stay-hero" aria-labelledby="stay-welcome">
  <div class="stay-hero-content">
    <div>
      <div class="stay-eyebrow">SÓNG &amp; PHỐ HOMESTAY</div>
      <h1 id="stay-welcome">Tìm homestay Đà Nẵng – Hội An</h1>
      <p>Chọn ngày lưu trú để xem phòng còn trống, giá từng đêm và tiền cọc.</p>
    </div>
    <div class="stay-hero-rule"><strong>Đặt tối đa 30 đêm</strong><span>Ngày trả phòng không tính tiền đêm.</span></div>
  </div>
    <div class="stay-search-fields">
      <div>
        <label for="ngay_nhan">Ngày nhận phòng</label>
        <input id="ngay_nhan" type="date" name="ngay_nhan" value="{{ $ngayNhan }}" min="{{ now()->toDateString() }}" class="form-control" required>
      </div>
      <div>
        <label for="ngay_tra">Ngày trả phòng</label>
        <input id="ngay_tra" type="date" name="ngay_tra" value="{{ $ngayTra }}" class="form-control" required>
      </div>
      <div>
        @include('rooms.partials.guests')
      </div>
      <div>
        <label for="khu_vuc">Khu vực</label>
        <select id="khu_vuc" name="khu_vuc" class="form-select">
          <option value="">Tất cả</option>
          <option value="Đà Nẵng" @selected(($filters['khu_vuc'] ?? '') === 'Đà Nẵng')>Đà Nẵng</option>
          <option value="Hội An" @selected(($filters['khu_vuc'] ?? '') === 'Hội An')>Hội An</option>
        </select>
      </div>
      <button type="submit" class="btn btn-success stay-search-button">Tìm phòng trống</button>
    </div>
</section>
    <details class="stay-search-extra" @if(!empty($filters['q']) || !empty($filters['tien_nghi']) || !empty($filters['sap_xep'])) open @endif>
      <summary>Tiện nghi, từ khóa và sắp xếp</summary>
      <div class="row g-3 pt-3">
        <div class="col-sm-7">
          <label for="q">Tên phòng hoặc địa chỉ</label>
          <input id="q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Ví dụ An Bàng">
        </div>
        <div class="col-sm-5">
          <label for="sap_xep">Sắp xếp</label>
          <select id="sap_xep" name="sap_xep" class="form-select">
            <option value="">Giá cơ bản thấp trước</option>
            <option value="gia_giam" @selected(($filters['sap_xep'] ?? '') === 'gia_giam')>Giá cơ bản cao trước</option>
            <option value="danh_gia" @selected(($filters['sap_xep'] ?? '') === 'danh_gia')>Đánh giá cao trước</option>
          </select>
        </div>
      </div>
      <fieldset class="mt-3">
        <legend>Tiện nghi <span>· Phòng có đủ các mục đã chọn</span></legend>
        <div class="stay-amenity-filters">
          @foreach($tienNghis as $tn)
            <label for="tn{{ $tn->id }}">
              <input class="form-check-input" type="checkbox" name="tien_nghi[]" id="tn{{ $tn->id }}" value="{{ $tn->id }}" @checked(in_array($tn->id, $filters['tien_nghi'] ?? []))>
              {{ $tn->ten }}
            </label>
          @endforeach
        </div>
      </fieldset>
      <button type="submit" class="btn btn-outline-success btn-sm mt-3">Áp dụng bộ lọc</button>
    </details>
  </form>

  @include('rooms.partials.coupons')
  @include('rooms.partials.explore')
  <section id="phong-trong" class="stay-results" aria-labelledby="results-title">
    <header class="stay-results-heading">
      <div>
        <h2 id="results-title">Phòng còn trống</h2>
        @if($hopLe)
          <p>{{ $phongs->total() }} phòng · {{ \Illuminate\Support\Carbon::parse($ngayNhan)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($ngayTra)->format('d/m/Y') }}</p>
        @else
          <p>Kiểm tra lại thông tin tìm kiếm để xem kết quả.</p>
        @endif
      </div>
      @if($phongs->count())<a class="btn btn-outline-success btn-sm" href="#vi-tri">Xem vị trí</a>@endif
    </header>
    <div class="stay-grid">
      @forelse($phongs as $p)
        <article class="stay-card">
          @include('rooms.partials.photo', ['room' => $p])
          <div class="stay-card-body">
            <div class="stay-card-meta"><span>{{ $p->khu_vuc }} · {{ $p->loaiPhong->ten }}</span>
              @if($p->danh_gias_avg_so_sao)<span class="stay-rating" aria-label="{{ number_format($p->danh_gias_avg_so_sao, 1) }} trên 5 sao">★ {{ number_format($p->danh_gias_avg_so_sao, 1) }}</span>@endif
            </div>
            <h3>{{ $p->ten_phong }}</h3>
            <p class="stay-card-address">{{ $p->dia_chi }} · Tối đa {{ $p->so_khach_toi_da }} khách</p>
            @if($p->tienNghis->isNotEmpty())
              <ul class="stay-chips" aria-label="Tiện nghi nổi bật">
                @foreach($p->tienNghis->take(2) as $tn)<li>{{ $tn->ten }}</li>@endforeach
                @if($p->tienNghis->count() > 2)<li>+{{ $p->tienNghis->count() - 2 }} tiện nghi</li>@endif
              </ul>
            @endif
            <div class="stay-card-price">
              <div><strong>{{ number_format($p->bao_gia['tam_tinh'], 0, ',', '.') }} ₫</strong>
                <small>{{ $p->bao_gia['so_dem'] }} đêm · Cọc {{ number_format(round($p->bao_gia['tam_tinh'] * config('homestay.ty_le_coc')), 0, ',', '.') }} ₫</small>
              </div>
              <a href="{{ route('rooms.show', [$p, 'ngay_nhan' => $ngayNhan, 'ngay_tra' => $ngayTra, 'so_khach' => $filters['so_khach']]) }}" class="btn btn-outline-success btn-sm stretched-link" aria-label="Xem giá từng đêm của {{ $p->ten_phong }}">Xem chi tiết <span aria-hidden="true">↗</span></a>
            </div>
          </div>
        </article>
      @empty
        @if($hopLe)
          <div class="stay-empty">
            <h3>Chưa có phòng phù hợp</h3>
            <p>Thử đổi ngày lưu trú hoặc bỏ bớt bộ lọc tiện nghi.</p>
            <a href="#tim-phong" class="btn btn-success btn-sm">Sửa tìm kiếm</a>
          </div>
        @endif
      @endforelse
    </div>
    <div class="stay-pagination">{{ $phongs->fragment('phong-trong')->links() }}</div>
  </section>
  @if($phongs->count())
    @include('rooms.partials.locations', ['roomsOnPage' => $phongs->getCollection()])
  @endif
  @include('rooms.partials.home-reviews')
  @include('rooms.partials.home-info')
</div>
@endsection
