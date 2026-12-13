@php
  $actualPhoto = $room->anh_url;
  $demoPhoto = $actualPhoto ? null : $room->anh_minh_hoa_url;
@endphp
<div class="stay-photo {{ $photoClass ?? '' }}">
  @if($actualPhoto || $demoPhoto)
    <img src="{{ $actualPhoto ?: $demoPhoto }}" alt="{{ $actualPhoto ? $room->ten_phong : 'Thiết kế tham khảo – '.$room->ten_phong }}"
         width="1672" height="941" @isset($eagerPhoto) fetchpriority="high" @else loading="lazy" @endisset decoding="async">
    @if(isset($eagerPhoto))<button class="photo-open" type="button" data-photo-open data-photo-index="0">⛶ Xem ảnh phòng</button>@endif
  @else
    <span class="stay-no-photo">Chưa có ảnh phòng</span>
  @endif
</div>
