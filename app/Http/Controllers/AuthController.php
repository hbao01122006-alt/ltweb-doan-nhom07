<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\AccountRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:150', 'password' => 'required|string|max:4096']);

        $data['email'] = Str::lower($data['email']);

        // Chỉ tài khoản đang hoạt động mới đăng nhập được; throttle:5,1 ở route chống dò mật khẩu
        $ok = Auth::attempt($data + ['dang_hoat_dong' => true], $request->boolean('nho_toi'));
        if (!$ok) {
            Log::notice('Đăng nhập web thất bại', ['ip' => $request->ip()]);
            return back()->withInput($request->only('email'))->withErrors(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate(); // chống session fixation

        $vaiTro = $request->user()->vai_tro;
        $macDinh = match ($vaiTro) {
            'quan_tri' => route('admin.dashboard'),
            'le_tan'   => route('reception.index'),
            default    => route('rooms.index'),
        };
        return redirect()->intended($macDinh);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
        $data = $request->validate(AccountRules::profile() + [
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => AccountRules::password(),
        ]);

        try {
            $user = User::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email này đã được đăng ký.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('rooms.index')->with('success', 'Đăng ký thành công. Chào mừng bạn đến với Sóng & Phố!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('rooms.index');
    }
}
