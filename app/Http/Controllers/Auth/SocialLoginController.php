<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use Exception;

class SocialLoginController extends Controller
{
    protected $allowedProviders = ['google'];

    /**
     * Chuyển người dùng đến trang xác thực Google.
     */
    public function redirect(Request $request, $provider)
    {
        if (!in_array($provider, $this->allowedProviders, true)) {
            return redirect()->route('login')->with(
                'error',
                'Phương thức đăng nhập không được hỗ trợ.'
            );
        }

        if (
            empty(config("services.{$provider}.client_id")) ||
            empty(config("services.{$provider}.client_secret"))
        ) {
            return redirect()->route('login')->with(
                'error',
                'Đăng nhập Google chưa được cấu hình.'
            );
        }

        try {
            return Socialite::driver($provider)
                ->with(['prompt' => 'select_account'])
                ->redirect();

        } catch (Exception $e) {
            Log::warning('Google OAuth redirect failed.', [
                'exception' => get_class($e),
            ]);

            return redirect()->route('login')->with(
                'error',
                'Không thể kết nối với Google. Vui lòng thử lại.'
            );
        }
    }

    /**
     * Xử lý kết quả xác thực từ Google.
     */
    public function callback(Request $request, $provider)
    {
        if (!in_array($provider, $this->allowedProviders, true)) {
            return redirect()->route('login')->with(
                'error',
                'Phương thức đăng nhập không được hỗ trợ.'
            );
        }

        if ($request->has('error')) {
            return redirect()->route('login')->with(
                'error',
                'Bạn đã hủy hoặc Google từ chối xác thực.'
            );
        }

        try {
            // Giữ nguyên kiểm tra OAuth State.
            $socialUser = Socialite::driver($provider)->user();

            $socialId = (string) $socialUser->getId();
            $email = $socialUser->getEmail();
            $name = $socialUser->getName() ?: 'Khách hàng Google';
            $avatar = $socialUser->getAvatar();

            $rawUser = $socialUser->getRaw();

            $emailVerified = filter_var(
                $rawUser['email_verified']
                    ?? $rawUser['verified_email']
                    ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            // Chỉ chấp nhận email đã được Google xác minh.
            if (
                empty($socialId) ||
                empty($email) ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                !$emailVerified
            ) {
                return redirect()->route('login')->with(
                    'error',
                    'Không thể xác minh tài khoản Google.'
                );
            }

            // Tìm tài khoản đã liên kết với Google.
            $user = User::where('provider', $provider)
                ->where('provider_id', $socialId)
                ->first();

            if ($user) {
                // Chỉ cho phép khách hàng đăng nhập qua Google.
                if ($user->role !== 'customer') {
                    return redirect()->route('login')->with(
                        'error',
                        'Vui lòng sử dụng phương thức đăng nhập dành cho nhân viên.'
                    );
                }

                if (!$user->isActive()) {
                    return redirect()->route('login')->with(
                        'error',
                        'Tài khoản của bạn đã bị khóa.'
                    );
                }

                // Không lưu Access Token nếu không sử dụng Google API.
                $user->provider_token = null;

                if ($avatar && empty($user->avatar)) {
                    $user->avatar = $avatar;
                }

                $user->save();

            } else {
                // Không tự động liên kết tài khoản chỉ dựa vào email.
                $existingUser = User::where('email', $email)->first();

                if ($existingUser) {
                    return redirect()->route('login')->with(
                        'error',
                        'Email đã tồn tại. Vui lòng sử dụng phương thức đăng nhập ban đầu hoặc liên hệ hỗ trợ.'
                    );
                }

                // Tạo tài khoản khách hàng mới.
                $user = new User([
                    'name' => $name,
                    'email' => $email,
                    'role' => 'customer',
                    'status' => 'active',
                    'provider' => $provider,
                    'provider_id' => $socialId,
                    'avatar' => $avatar,
                    'password' => Hash::make(Str::random(64)),
                ]);

                $user->email_verified_at = now();
                $user->save();
            }

            // Đăng nhập sau khi xác thực thành công.
            Auth::login($user);

            // Tạo lại session ID để bảo vệ phiên đăng nhập.
            $request->session()->regenerate();

            return redirect()->route('home')->with(
                'success',
                'Đăng nhập Google thành công! Chào mừng bạn, '
                    . $user->name . '.'
            );

        } catch (Exception $e) {
            Log::error('Google OAuth callback failed.', [
                'exception' => get_class($e),
            ]);

            return redirect()->route('login')->with(
                'error',
                'Đăng nhập Google thất bại. Vui lòng thử lại.'
            );
        }
    }
}