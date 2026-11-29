<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordRequest;
use App\Http\Requests\ProfileRequest;
use App\Services\Account\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user(), 'timezones' => timezone_identifiers_list()]);
    }

    public function update(ProfileRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $this->accounts->updateProfile($user, $request->validated(), $request->session()->getId());
        $request->session()->regenerate();
        $user->refresh();

        $requiresVerification = ! $user->hasVerifiedEmail();
        if ($requiresVerification) {
            $user->sendEmailVerificationNotification();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $requiresVerification
                    ? 'Đã cập nhật hồ sơ. Vui lòng xác minh lại địa chỉ email mới.'
                    : 'Đã cập nhật hồ sơ.',
                'requires_verification' => $requiresVerification,
                'redirect_url' => $requiresVerification ? route('verification.notice') : null,
                'user' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'timezone' => $user->timezone,
                ],
            ]);
        }

        if ($requiresVerification) {
            return to_route('verification.notice');
        }

        return back()->with('success', 'Đã cập nhật hồ sơ.')->with('profile_active_tab', 'account');
    }

    public function password(PasswordRequest $request): RedirectResponse|JsonResponse
    {
        $this->accounts->changePassword($request->user(), $request->validated('password'), $request->session()->getId());
        $request->session()->regenerate();

        $message = 'Đã đổi mật khẩu và kết thúc các phiên đăng nhập khác.';
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message)->with('profile_active_tab', 'password');
    }
}
