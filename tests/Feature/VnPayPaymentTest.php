<?php

namespace Tests\Feature;

use App\Models\DatPhong;
use App\Models\GiaoDichThanhToan;
use App\Services\BookingService;

/** Thanh toán cọc VNPay Sandbox: chống thu cọc nhiều lần, IPN idempotent, đối soát khoản tiền cần hoàn. */
class VnPayPaymentTest extends HomestayTestCase
{
    private const SECRET = 'test-secret-key';

    protected function setUp(): void
    {
        parent::setUp();
        config(['homestay.vnpay' => [
            'tmn_code' => 'TESTCODE', 'hash_secret' => self::SECRET,
            'url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'return_url' => 'http://localhost/thanh-toan/vnpay-return', 'het_han_phut' => 15,
        ]]);
    }

    private function taoDonVnPay(): DatPhong
    {
        $khach = $this->taoUser();
        return app(BookingService::class)->taoDonDatPhong(
            $khach->id,
            $this->duLieuDat($this->taoPhong(), $this->ngay(5), $this->ngay(7), ['phuong_thuc_coc' => 'vnpay_qr'])
        );
    }

    /** Tạo query IPN có chữ ký đúng như VNPay gửi về. */
    private function ipn(GiaoDichThanhToan $gd, string $ma = '00'): string
    {
        $p = [
            'vnp_TmnCode' => 'TESTCODE', 'vnp_Amount' => $gd->so_tien * 100, 'vnp_TxnRef' => $gd->ma_tham_chieu,
            'vnp_ResponseCode' => $ma, 'vnp_TransactionStatus' => $ma, 'vnp_TransactionNo' => '1400' . $gd->id,
            'vnp_BankCode' => 'NCB', 'vnp_PayDate' => '20261204120000',
        ];
        ksort($p);
        $p['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($p, '', '&', PHP_QUERY_RFC1738), self::SECRET);

        return '/thanh-toan/vnpay-ipn?' . http_build_query($p);
    }

    private function giaoDichKhoiTao(DatPhong $don, string $ma): GiaoDichThanhToan
    {
        return GiaoDichThanhToan::create([
            'dat_phong_id' => $don->id, 'cong_thanh_toan' => 'vnpay', 'ma_tham_chieu' => $ma,
            'so_tien' => $don->tien_coc, 'trang_thai' => 'khoi_tao',
        ]);
    }

    private function txnRefTuUrl(string $url): string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        return $q['vnp_TxnRef'];
    }

    public function test_bam_thanh_toan_nhieu_lan_dung_lai_cung_ma_giao_dich(): void
    {
        $don = $this->taoDonVnPay();
        $khach = \App\Models\User::find($don->nguoi_dung_id);

        $lan1 = $this->actingAs($khach)->post(route('payment.vnpay', $don));
        $lan2 = $this->post(route('payment.vnpay', $don));

        $this->assertSame(1, GiaoDichThanhToan::where('dat_phong_id', $don->id)->count());
        $this->assertSame($this->txnRefTuUrl($lan1->headers->get('Location')), $this->txnRefTuUrl($lan2->headers->get('Location')));
    }

    public function test_giao_dich_het_han_thi_tao_ma_moi(): void
    {
        $don = $this->taoDonVnPay();
        $khach = \App\Models\User::find($don->nguoi_dung_id);

        $this->actingAs($khach)->post(route('payment.vnpay', $don));
        GiaoDichThanhToan::query()->update(['created_at' => now()->subMinutes(20)]);
        $this->post(route('payment.vnpay', $don));

        $this->assertSame(2, GiaoDichThanhToan::where('dat_phong_id', $don->id)->distinct('ma_tham_chieu')->count('ma_tham_chieu'));
    }

    public function test_don_da_co_giao_dich_thanh_cong_khong_cho_thanh_toan_lai(): void
    {
        $don = $this->taoDonVnPay();
        $khach = \App\Models\User::find($don->nguoi_dung_id);
        $gd = $this->giaoDichKhoiTao($don, 'DA_TRA_1');
        $gd->update(['trang_thai' => 'thanh_cong', 'thanh_toan_luc' => now()]);

        $this->actingAs($khach)->post(route('payment.vnpay', $don))
            ->assertRedirect(route('bookings.mine'))->assertSessionHas('error');
        $this->assertSame(1, GiaoDichThanhToan::where('dat_phong_id', $don->id)->count());
    }

    public function test_ipn_thanh_cong_xac_nhan_don_va_chi_xu_ly_mot_lan(): void
    {
        $don = $this->taoDonVnPay();
        $gd = $this->giaoDichKhoiTao($don, 'REF_OK_1');

        $this->get($this->ipn($gd))->assertJson(['RspCode' => '00']);
        $this->assertSame('da_xac_nhan', $don->fresh()->trang_thai);
        $this->assertFalse($gd->fresh()->can_hoan_tien);

        $this->get($this->ipn($gd))->assertJson(['RspCode' => '02']);
        $this->assertSame(1, GiaoDichThanhToan::where('trang_thai', 'thanh_cong')->count());
    }

    public function test_ipn_sai_chu_ky_bi_tu_choi(): void
    {
        $don = $this->taoDonVnPay();
        $gd = $this->giaoDichKhoiTao($don, 'REF_BAD_1');

        // Sửa số tiền sau khi đã ký => chữ ký không còn khớp
        $this->get($this->ipn($gd) . '&vnp_Amount=1')->assertJson(['RspCode' => '97']);
        $this->assertSame('cho_coc', $don->fresh()->trang_thai);
    }

    public function test_thanh_toan_trung_hai_giao_dich_duoc_danh_dau_can_hoan(): void
    {
        $don = $this->taoDonVnPay();
        $dau = $this->giaoDichKhoiTao($don, 'REF_DUP_1');
        $sau = $this->giaoDichKhoiTao($don, 'REF_DUP_2');

        $this->get($this->ipn($dau))->assertJson(['RspCode' => '00']);
        $this->get($this->ipn($sau))->assertJson(['RspCode' => '00']);

        $this->assertSame('da_xac_nhan', $don->fresh()->trang_thai);
        $this->assertFalse($dau->fresh()->can_hoan_tien);
        $this->assertTrue($sau->fresh()->can_hoan_tien, 'Giao dịch thành công thứ hai phải được đánh dấu cần hoàn.');
        $this->assertStringContainsString('trùng', $sau->fresh()->ly_do_can_hoan);
    }

    public function test_tien_ve_khi_don_da_huy_duoc_danh_dau_can_hoan(): void
    {
        $don = $this->taoDonVnPay();
        $gd = $this->giaoDichKhoiTao($don, 'REF_LATE_1');
        $don->update(['trang_thai' => 'da_huy']);

        $this->get($this->ipn($gd))->assertJson(['RspCode' => '00']);

        $this->assertSame('da_huy', $don->fresh()->trang_thai, 'Không tự mở lại đơn đã hủy.');
        $this->assertTrue($gd->fresh()->can_hoan_tien);
    }

    public function test_chu_nha_doi_soat_va_ghi_nhan_hoan_tien(): void
    {
        $don = $this->taoDonVnPay();
        $gd = $this->giaoDichKhoiTao($don, 'REF_RF_1');
        $don->update(['trang_thai' => 'da_huy']);
        $this->get($this->ipn($gd));

        $this->actingAs($this->taoUser())->get('/quan-tri/doi-soat-thanh-toan')->assertForbidden();
        $this->flushSession();

        $cn = $this->taoUser('quan_tri');
        $this->actingAs($cn)->get('/quan-tri/doi-soat-thanh-toan')->assertOk()->assertSee('REF_RF_1');

        $url = route('admin.payments.refunded', $gd);
        $this->patch($url, [])->assertSessionHasErrors('ghi_chu_hoan_tien');
        $this->patch($url, ['ghi_chu_hoan_tien' => 'Hoàn qua merchant portal, mã HT001'])->assertSessionHas('success');

        $this->assertNotNull($gd->fresh()->da_hoan_tien_luc);
        $this->patch($url, ['ghi_chu_hoan_tien' => 'lần 2'])->assertNotFound();
        $this->get('/quan-tri/doi-soat-thanh-toan')->assertOk()->assertSee('HT001');
    }
}
