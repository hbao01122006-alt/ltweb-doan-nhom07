<?php

namespace App\Http\Requests;

use App\Support\StayRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->vai_tro === 'khach_hang';
    }

    public function rules(): array
    {
        $methods = ['tai_quay'];
        if (\App\Services\VnPaySandboxService::configured()) $methods[] = 'vnpay_qr';
        if (\App\Support\MomoQr::available()) $methods[] = 'momo_qr';

        return StayRules::rules() + [
            'phong_id'        => ['required', 'integer', 'exists:phong,id'],
            'so_khach'        => ['required', 'integer', 'min:1', 'max:12'],
            'ten_khach'       => ['required', 'string', 'max:120'],
            'sdt_khach'       => ['required', 'string', 'regex:/^(0|\+84)[0-9]{9,10}$/'],
            'ma_giam_gia'     => ['nullable', 'string', 'max:30'],
            'phuong_thuc_coc' => ['nullable', \Illuminate\Validation\Rule::in($methods)],
            'ghi_chu'         => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['sdt_khach.regex' => 'Số điện thoại phải bắt đầu bằng 0 hoặc +84 và có 10–11 chữ số.'];
    }

    public function withValidator($validator): void
    {
        $validator->after(fn($v) => StayRules::kiemTraSoDem($v, $this->all()));
    }
}
