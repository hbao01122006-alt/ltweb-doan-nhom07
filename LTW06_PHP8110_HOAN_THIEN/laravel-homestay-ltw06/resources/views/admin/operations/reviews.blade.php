@extends('layouts.app')
@section('title','Quản lý đánh giá')
@section('content')
<div class="admin-page-heading"><div><div class="admin-kicker">CHĂM SÓC KHÁCH HÀNG</div><h1>Quản lý đánh giá</h1><p>Kiểm duyệt nội dung spam hoặc vi phạm. Không ẩn chỉ vì điểm thấp.</p></div></div>
<div class="row g-3 mb-4">
 @foreach([['Tổng đánh giá',$total],['Đang công khai',$total-$hidden],['Đã ẩn',$hidden],['Điểm công khai',$average ? number_format($average,1,',','.').' / 5' : '—']] as [$label,$value])
 <div class="col-6 col-lg-3"><div class="card card-body h-100"><small class="text-muted">{{ $label }}</small><strong class="fs-3">{{ $value }}</strong></div></div>
 @endforeach
</div>
<section class="card card-body mb-3"><form method="GET" class="row g-2 align-items-end">
 <div class="col-md-5"><label for="rq" class="form-label">Tìm nhận xét, phòng, email</label><input id="rq" name="q" class="form-control" maxlength="100" value="{{ request('q') }}"></div>
 <div class="col-md-3"><label for="rs" class="form-label">Số sao</label><select id="rs" name="sao" class="form-select"><option value="">Tất cả</option>@foreach(\App\Models\DanhGia::NHAN_SAO as $k=>$v)<option value="{{ $k }}" @selected(request('sao')==(string)$k)>{{ $k }} · {{ $v }}</option>@endforeach</select></div>
 <div class="col-md-2"><label for="rv" class="form-label">Hiển thị</label><select id="rv" name="hien_thi" class="form-select"><option value="">Tất cả</option><option value="1" @selected(request('hien_thi')==='1')>Công khai</option><option value="0" @selected(request('hien_thi')==='0')>Đã ẩn</option></select></div>
 <div class="col-md-2"><button class="btn btn-success w-100">Lọc</button></div>
</form></section>
<div class="d-grid gap-3">
@forelse($reviews as $review)
<article class="card card-body review-admin-card">
 <div class="d-flex flex-wrap justify-content-between gap-2"><div><a class="fw-semibold" href="{{ route('rooms.show',$review->phong_id) }}">{{ $review->phong?->ten_phong ?? 'Phòng đã thay đổi' }}</a><div class="small text-muted">#{{ $review->id }} · Đơn #{{ $review->dat_phong_id }} · {{ $review->nguoiDung?->ho_ten }} · {{ $review->nguoiDung?->email }}</div></div><div><span class="text-warning fw-bold">{{ str_repeat('★',(int)$review->so_sao) }}</span> <strong>{{ $review->so_sao }}/5</strong> · {{ $review->nhan_sao }} <span class="badge bg-{{ $review->dang_hien_thi?'success':'secondary' }}">{{ $review->dang_hien_thi?'Công khai':'Đã ẩn' }}</span></div></div>
 <p class="review-admin-text my-3">{{ $review->nhan_xet }}</p>
 <small class="text-muted mb-2">Cập nhật {{ $review->updated_at->format('d/m/Y H:i') }} @if($review->kiem_duyet_luc) · Kiểm duyệt {{ $review->kiem_duyet_luc->format('d/m/Y H:i') }} bởi {{ $review->kiemDuyetVien?->ho_ten ?? 'Quản trị' }} @endif</small>
 @if(!$review->dang_hien_thi)<p class="small">Lý do ẩn: {{ $review->ly_do_an }}</p>@endif
 <form method="POST" action="{{ route('admin.reviews.moderate',$review) }}" class="d-flex gap-2 align-items-end flex-wrap">@csrf @method('PATCH')<input type="hidden" name="dang_hien_thi" value="{{ $review->dang_hien_thi ? 0 : 1 }}">
 @if($review->dang_hien_thi)<div class="flex-grow-1"><label for="reason{{ $review->id }}" class="form-label small">Lý do ẩn (spam, thông tin cá nhân, nội dung vi phạm...)</label><input id="reason{{ $review->id }}" name="ly_do_an" class="form-control" required minlength="5" maxlength="255"></div><button class="btn btn-outline-danger">Ẩn đánh giá</button>@else<button class="btn btn-outline-success">Công khai lại</button>@endif
 </form>
</article>
@empty<div class="card card-body text-center text-muted py-4">Chưa có đánh giá phù hợp.</div>@endforelse
</div><div class="mt-3">{{ $reviews->links() }}</div>
@endsection
