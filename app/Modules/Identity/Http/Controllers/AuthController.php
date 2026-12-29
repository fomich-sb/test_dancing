<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'otpHint' => config('otp.test_code'),
        ]);
    }

    public function requestOtp(Request $request, OtpService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
        ]);

        $phone = $otp->request($validated['phone']);

        $request->session()->put('otp_phone', $phone);

        return back()->with('status', 'Код отправлен. Для прототипа используйте '.config('otp.test_code').'.');
    }

    public function verify(Request $request, OtpService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'code' => ['required', 'string', 'max:8'],
        ]);

        $phone = $otp->verify($validated['phone'], $validated['code']);

        $user = User::query()->firstOrCreate(
            ['phone' => $phone],
            ['phone_verified_at' => now()],
        );

        if ($user->phone_verified_at === null) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->forget('otp_phone');

        if ($user->tenants()->exists()) {
            $tenantId = $user->tenants()->orderBy('tenants.id')->value('tenants.id');
            $request->session()->put('current_tenant_id', $tenantId);
        }

        $fallback = $user->tenants()->exists()
            ? route('admin.dashboard')
            : route('onboarding.show');

        return redirect()->intended($fallback);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
