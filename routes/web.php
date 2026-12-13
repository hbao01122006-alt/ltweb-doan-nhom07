<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\ReviewAdminController;
use App\Http\Middleware\AdminAudit;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\Admin\AmenityAdminController;
use App\Http\Controllers\Admin\PaymentReconciliationController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Admin\RoomAdminController;
use App\Http\Controllers\Admin\RoomTypeAdminController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SavedRoomController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/up', static fn () => response('OK'));
Route::post('/tro-ly', [SupportController::class,'chatbot'])->middleware('throttle:15,1,chatbot')->name('support.chatbot');
Route::get('/', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/phong/{phong}', [RoomController::class, 'show'])->name('rooms.show');

// IPN từ cổng thanh toán VNPay (GET từ máy chủ VNPay, không có CSRF; xác thực bằng chữ ký HMAC-SHA512)
Route::get('/thanh-toan/vnpay-ipn', [PaymentController::class, 'vnpayIpn'])->name('payment.vnpay.ipn');

Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->middleware('throttle:5,1,web-login')->name('login.attempt');
    Route::get('/quen-mat-khau', [PasswordResetController::class, 'requestLink'])->name('password.request');
    Route::post('/quen-mat-khau', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1,reset-link')->name('password.email');
    Route::get('/dat-lai-mat-khau/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/dat-lai-mat-khau', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1,reset-password')->name('password.update');
    Route::get('/dang-ky', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/dang-ky', [AuthController::class, 'register'])->middleware('throttle:10,1,register')->name('register.store');
});

Route::middleware(['auth', 'active.account', 'auth.session'])->group(function () {
    Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('logout');

    Route::get('/tai-khoan', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('/tai-khoan', [AccountController::class, 'update'])->name('account.update');
    Route::put('/tai-khoan/mat-khau', [AccountController::class, 'password'])->middleware('throttle:5,1,change-password')->name('account.password');

    Route::get('/phong-da-luu', [SavedRoomController::class, 'index'])->name('saved.index');
    Route::post('/phong-da-luu/{phong}', [SavedRoomController::class, 'update'])->middleware('throttle:30,1,save-room')->name('saved.update');

    Route::get('/ho-tro', [SupportController::class,'index'])->name('support.index');
    Route::post('/ho-tro', [SupportController::class,'store'])->middleware('throttle:5,1,support-create')->name('support.store');
    Route::get('/ho-tro/thong-bao', [SupportController::class,'notifications'])->middleware('throttle:60,1,support-notification')->name('support.notifications');
    Route::get('/ho-tro/{ticket}', [SupportController::class,'show'])->name('support.show');
    Route::post('/ho-tro/{ticket}', [SupportController::class,'reply'])->middleware('throttle:15,1,support-reply')->name('support.reply');

    Route::get('/don-cua-toi', [BookingController::class, 'myBookings'])->name('bookings.mine');
    Route::get('/don-cua-toi/{datPhong}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/dat-phong', [BookingController::class, 'store'])->middleware('throttle:20,1,web-booking')->name('bookings.store');
    Route::post('/dat-phong/{datPhong}/huy', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/dat-phong/{datPhong}/ical', [BookingController::class, 'downloadIcal'])->name('bookings.ical');
    Route::post('/dat-phong/{datPhong}/danh-gia', [ReviewController::class, 'store'])->name('reviews.store');

    Route::get('/thanh-toan/{datPhong}/momo-qr', [PaymentController::class, 'momoQr'])->name('payment.momo.qr');
    Route::post('/thanh-toan/{datPhong}/vnpay', [PaymentController::class, 'payWithVnPay'])->name('payment.vnpay');
    Route::get('/thanh-toan/vnpay-return', [PaymentController::class, 'vnpayReturn'])->name('payment.vnpay.return');

    // Quầy lễ tân: lễ tân và chủ nhà
    Route::middleware('role:le_tan,quan_tri')->prefix('le-tan')->group(function () {
        Route::get('/up', static fn () => response('OK'));
        Route::get('/', [ReceptionController::class, 'index'])->name('reception.index');
        Route::patch('/don/{datPhong}/trang-thai', [ReceptionController::class, 'updateStatus'])->name('reception.status');
        Route::post('/don/{datPhong}/thu-phan-con-lai', [ReceptionController::class, 'thuTienConLai'])->name('reception.balance');
    });

    // Chủ nhà
    Route::middleware(['role:quan_tri', AdminAudit::class])->prefix('quan-tri')->group(function () {
        Route::get('/up', static fn () => response('OK'));
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/danh-gia', [ReviewAdminController::class,'index'])->name('admin.reviews.index');
        Route::patch('/danh-gia/{review}', [ReviewAdminController::class,'moderate'])->name('admin.reviews.moderate');
        Route::get('/nhat-ky', [ReviewAdminController::class,'audit'])->name('admin.audit.index');
        Route::get('/bao-cao-doanh-thu', [AdminDashboardController::class,'export'])->name('admin.stats.export');
        Route::get('/don-hang', [OperationsController::class,'bookings'])->name('admin.bookings.index');
        Route::get('/don-hang/{datPhong}', [OperationsController::class,'booking'])->name('admin.bookings.show');
        Route::post('/don-hang/{datPhong}/huy', [OperationsController::class,'cancel'])->name('admin.bookings.cancel');
        Route::get('/uu-dai', [OperationsController::class,'coupons'])->name('admin.coupons.index');
        Route::post('/uu-dai', [OperationsController::class,'saveCoupon'])->name('admin.coupons.store');
        Route::put('/uu-dai/{coupon}', [OperationsController::class,'saveCoupon'])->name('admin.coupons.update');
        Route::patch('/uu-dai/{coupon}/trang-thai', [OperationsController::class,'toggleCoupon'])->name('admin.coupons.toggle');
        Route::post('/phong/{phong}/anh', [OperationsController::class,'uploadPhoto'])->name('admin.rooms.photo.store');
        Route::delete('/phong/{phong}/anh/{photo}', [OperationsController::class,'deletePhoto'])->name('admin.rooms.photo.destroy');
        Route::get('/ho-tro', [SupportController::class,'adminIndex'])->name('admin.support.index');
        Route::get('/ho-tro/thong-bao', [SupportController::class,'adminNotifications'])->middleware('throttle:60,1,admin-notification')->name('admin.support.notifications');
        Route::get('/ho-tro/{ticket}', [SupportController::class,'adminShow'])->name('admin.support.show');
        Route::post('/ho-tro/{ticket}', [SupportController::class,'adminReply'])->middleware('throttle:30,1,admin-support')->name('admin.support.reply');
        Route::patch('/ho-tro/{ticket}/trang-thai', [SupportController::class,'status'])->name('admin.support.status');
        Route::get('/tai-khoan', [UserAdminController::class, 'index'])->name('admin.users.index');
        Route::patch('/tai-khoan/{user}', [UserAdminController::class, 'update'])->name('admin.users.update');
        Route::get('/lich', [AdminDashboardController::class, 'calendar'])->name('admin.calendar');
        Route::post('/dong-phong', [AdminDashboardController::class, 'storeClosure'])->name('admin.closure.store');
        Route::delete('/dong-phong/{dongPhong}', [AdminDashboardController::class, 'destroyClosure'])->name('admin.closure.destroy');
        Route::get('/doi-soat-thanh-toan', [PaymentReconciliationController::class, 'index'])->name('admin.payments.index');
        Route::patch('/doi-soat-thanh-toan/{giaoDich}/da-hoan', [PaymentReconciliationController::class, 'markRefunded'])->name('admin.payments.refunded');
        Route::get('/gia-dac-biet', [AdminDashboardController::class, 'specialPrices'])->name('admin.special_price.index');
        Route::post('/gia-dac-biet', [AdminDashboardController::class, 'storeSpecialPrice'])->name('admin.special_price.store');
        // Quản lý phòng & tiện nghi
        Route::get('/phong', [RoomAdminController::class, 'index'])->name('admin.rooms.index');
        Route::get('/phong/them', [RoomAdminController::class, 'create'])->name('admin.rooms.create');
        Route::post('/phong', [RoomAdminController::class, 'store'])->name('admin.rooms.store');
        Route::get('/phong/{phong}/sua', [RoomAdminController::class, 'edit'])->name('admin.rooms.edit');
        Route::put('/phong/{phong}', [RoomAdminController::class, 'update'])->name('admin.rooms.update');
        Route::patch('/phong/{phong}/an-hien', [RoomAdminController::class, 'toggle'])->name('admin.rooms.toggle');
        Route::delete('/phong/{phong}', [RoomAdminController::class, 'destroy'])->name('admin.rooms.destroy');
        Route::get('/loai-phong', [RoomTypeAdminController::class, 'index'])->name('admin.types.index');
        Route::post('/loai-phong', [RoomTypeAdminController::class, 'store'])->name('admin.types.store');
        Route::put('/loai-phong/{loaiPhong}', [RoomTypeAdminController::class, 'update'])->name('admin.types.update');
        Route::delete('/loai-phong/{loaiPhong}', [RoomTypeAdminController::class, 'destroy'])->name('admin.types.destroy');
        Route::get('/tien-nghi', [AmenityAdminController::class, 'index'])->name('admin.amenities.index');
        Route::post('/tien-nghi', [AmenityAdminController::class, 'store'])->name('admin.amenities.store');
        Route::put('/tien-nghi/{tienNghi}', [AmenityAdminController::class, 'update'])->name('admin.amenities.update');
        Route::delete('/tien-nghi/{tienNghi}', [AmenityAdminController::class, 'destroy'])->name('admin.amenities.destroy');

        Route::delete('/gia-dac-biet/{giaDacBiet}', [AdminDashboardController::class, 'destroySpecialPrice'])->name('admin.special_price.destroy');
    });
});
