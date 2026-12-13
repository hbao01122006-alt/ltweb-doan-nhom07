<label>Chọn số lượng</label>
<details class="stay-guest-picker" data-guests>
  <summary><span data-guest-summary>{{ $filters['nguoi_lon'] ?? ($filters['so_khach'] ?? 2) }} người lớn · {{ $filters['tre_em'] ?? 0 }} trẻ em · 1 phòng</span><span aria-hidden="true">⌄</span></summary>
  <div class="stay-guest-panel">
    @foreach(['nguoi_lon' => ['Người lớn', 'Từ 1 người', 1, 12, $filters['nguoi_lon'] ?? ($filters['so_khach'] ?? 2)], 'tre_em' => ['Trẻ em', 'Tính vào sức chứa phòng', 0, 11, $filters['tre_em'] ?? 0]] as $key => [$title, $note, $min, $max, $value])
      <div class="stay-guest-row"><div><label for="{{ $key }}">{{ $title }}</label><small>{{ $note }}</small></div><div class="stay-stepper"><button type="button" data-step="-1" aria-label="Giảm {{ $title }}">−</button><input id="{{ $key }}" name="{{ $key }}" type="number" min="{{ $min }}" max="{{ $max }}" value="{{ $value }}" required><button type="button" data-step="1" aria-label="Tăng {{ $title }}">+</button></div></div>
    @endforeach
    <div class="stay-guest-row"><div><strong>Phòng</strong><small>Mỗi đơn đặt 1 phòng</small></div><strong>1</strong></div>
    <p class="small text-muted mb-2">Tổng tối đa 12 khách, tùy sức chứa từng phòng.</p>
    <button type="button" class="btn btn-outline-success btn-sm w-100" data-guest-done>Xong</button>
  </div>
</details>
