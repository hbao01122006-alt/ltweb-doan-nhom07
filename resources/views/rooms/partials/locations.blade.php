@php
  $markers = $roomsOnPage->filter(fn ($room) => $room->vi_do !== null && $room->kinh_do !== null)
    ->map(fn ($room) => ['name' => $room->ten_phong, 'address' => $room->dia_chi, 'lat' => (float) $room->vi_do, 'lng' => (float) $room->kinh_do])
    ->values();
@endphp
<section class="stay-locations" id="vi-tri" aria-labelledby="locations-title">
  <header class="stay-results-heading">
    <div><h2 id="locations-title">Vị trí phòng</h2><p>Địa chỉ các phòng trên trang này.</p></div>
  </header>
  <div class="stay-locations-grid @if($markers->isEmpty()) stay-locations-list-only @endif">
    @if($markers->isNotEmpty())
      <details class="stay-map-box" data-stay-map-details>
        <summary>Mở bản đồ khu vực</summary>
        <div id="stay-map" class="stay-map" role="region" aria-label="Bản đồ khu vực Đà Nẵng và Hội An"
             data-tile-url="{{ config('homestay.ban_do.tile_url') }}" data-tile-attribution="{{ config('homestay.ban_do.attribution') }}"
             data-markers="{{ $markers->toJson() }}"></div>
        <p data-map-status hidden>Không tải được bản đồ nền (cần kết nối Internet). Địa chỉ từng phòng vẫn có trong danh sách bên cạnh.</p>
        <p>Ghim đặt theo tọa độ khu phố của từng phòng; vị trí phòng mẫu mang tính minh họa. Bấm “Bản đồ ↗” để xem chi tiết trên OpenStreetMap.</p>
      </details>
    @endif
    <ul class="stay-location-list">
      @foreach($roomsOnPage as $room)
        <li><div><strong>{{ $room->ten_phong }}</strong><small>{{ $room->dia_chi }}</small></div>
          @if($room->vi_do !== null && $room->kinh_do !== null)
            <a href="https://www.openstreetmap.org/?mlat={{ $room->vi_do }}&amp;mlon={{ $room->kinh_do }}#map=16/{{ $room->vi_do }}/{{ $room->kinh_do }}"
               rel="noopener noreferrer" target="_blank" aria-label="Mở vị trí của {{ $room->ten_phong }} trên OpenStreetMap">Bản đồ ↗</a>
          @endif
        </li>
      @endforeach
    </ul>
  </div>
</section>
@if($markers->isNotEmpty())
  @push('styles')<link rel="stylesheet" href="{{ asset('assets/vendor/leaflet.css') }}">@endpush
  @push('scripts')
    <script src="{{ asset('assets/vendor/leaflet.js') }}"></script>
    <script src="{{ asset('js/stay-map.js') }}"></script>
  @endpush
@endif
