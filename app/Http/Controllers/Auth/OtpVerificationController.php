<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OtpVerificationController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('tasks.index');
        }

        return Inertia::render('Auth/VerifyOtp', [
            'email' => $request->user()->email,
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        $user = $request->user();

        if (
            ! $user->otp_code ||
            $user->otp_code !== $request->otp ||
            now()->greaterThan($user->otp_expires_at)
        ) {
            throw ValidationException::withMessages([
                'otp' => 'কোডটি সঠিক নয় অথবা মেয়াদ শেষ হয়ে গেছে।',
            ]);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ])->save();

        return redirect()->intended(route('tasks.index', absolute: false));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        // খুব ঘন ঘন resend আটকাতে সামান্য থ্রটল
        if ($user->otp_expires_at && now()->diffInSeconds($user->otp_expires_at, false) > 9 * 60) {
            return back()->withErrors(['otp' => 'একটু পরে আবার চেষ্টা করুন।']);
        }

        $otp = (string) random_int(100000, 999999);

        $user->forceFill([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ])->save();

        try {
            Mail::to($user->email)->send(new OtpMail($otp));
        } catch (\Throwable $e) {
            Log::error('OTP resend failed: '.$e->getMessage());
            return back()->withErrors(['otp' => 'মেইল পাঠাতে সমস্যা হয়েছে, আবার চেষ্টা করুন।']);
        }

        return back()->with('status', 'otp-sent');
    }
}