<div class="admin-nav-brand"><span class="admin-brand-mark">S&P</span><div><strong>Quản trị hệ thống</strong><small>Sóng & Phố Homestay</small></div></div>
<nav class="admin-menu" aria-label="Quản trị">
@foreach([
 'TỔNG QUAN'=>[['admin.dashboard','admin.dashboard','▥','Bảng điều khiển'],['admin.bookings.index','admin.bookings.*','▤','Đơn khách hàng'],['admin.support.index','admin.support.*','✉','Hỗ trợ & khiếu nại'],['admin.reviews.index','admin.reviews.*','★','Quản lý đánh giá']],
 'KINH DOANH'=>[['admin.rooms.index','admin.rooms.*','▣','Quản lý phòng'],['admin.types.index','admin.types.*','▦','Loại phòng'],['admin.amenities.index','admin.amenities.*','◇','Tiện nghi'],['admin.calendar','admin.calendar','▦','Lịch & đóng phòng'],['admin.coupons.index','admin.coupons.*','%','Mã ưu đãi'],['admin.special_price.index','admin.special_price.*','₫','Giá đặc biệt']],
 'HỆ THỐNG'=>[['admin.payments.index','admin.payments.*','↔','Đối soát thanh toán'],['admin.users.index','admin.users.*','♙','Tài khoản'],['admin.audit.index','admin.audit.*','≡','Nhật ký quản trị'],['reception.index','reception.*','↪','Quầy lễ tân'],['rooms.index','rooms.index','⌂','Xem website']]] as $group=>$items)
 <div class="admin-menu-label">{{ $group }}</div>
 @foreach($items as [$route,$pattern,$icon,$label])<a class="admin-menu-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif><span aria-hidden="true">{{ $icon }}</span>{{ $label }}@if($route==='admin.support.index')<span class="unread-badge" data-notification-count data-notification-url="{{ route('admin.support.notifications') }}" hidden></span>@endif</a>@endforeach
@endforeach
</nav>
<div class="admin-profile"><strong>{{ auth()->user()->ho_ten }}</strong><small>Quản trị viên</small><a href="{{ route('account.edit') }}">Cài đặt tài khoản</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-light w-100">Đăng xuất</button></form></div>
