<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * Show login form
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }
    
    /**
     * Handle login
     */
    public function login(Request $request)
        {
            $request->validate([
                'username' => 'required|string',
                'password' => 'required|string',
            ]);

            $credentials = [
                'username' => $request->username,
                'password' => $request->password,
            ];

            if (Auth::attempt($credentials, $request->filled('remember'))) {
                $user = Auth::user();

                // Check if user is suspended (suspended users cannot login at all)
                if ($user->isSuspended()) {
                    Auth::logout();
                    $reason = $user->suspended_reason ? " Reason: {$user->suspended_reason}" : '';
                    return back()->withErrors([
                        'username' => "Your account has been suspended.{$reason}",
                    ])->withInput($request->only('username'));
                }

                $request->session()->regenerate();

                // If email not verified, send email OTP and redirect to email verification
                if (!$user->isVerified()) {
                    // Send email verification OTP automatically
                    $this->sendEmailVerificationOTP($user);

                    return redirect()->route('email.verification')->with('info', 'Please verify your email address to continue. We have sent you a new verification code.');
                }

                // If email verified but not approved, auto-approve
                if ($user->email_verified_at && !$user->isApproved()) {
                    $user->update(['approved' => true]);
                }

                return redirect()->intended(route('dashboard'));
            }

            return back()->withErrors([
                'username' => 'The provided credentials do not match our records.',
            ])->withInput($request->only('username'));
        }
    
    /**
     * Show register form
     */
    public function showRegister()
    {
        return view('auth.register', [
            'smsVerification' => app(\App\Services\SettingsService::class)->smsVerificationEnabled(),
        ]);
    }
    
    /**
     * Show the "choose a new password" page from the emailed link
     */
    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Save the new password chosen from the emailed link
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|max:100|confirmed',
        ]);

        $status = \Illuminate\Support\Facades\Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                $user->signOutEverywhere();
            }
        );

        if ($status !== \Illuminate\Support\Facades\Password::PASSWORD_RESET) {
            return back()->withErrors([
                'password' => 'This reset link is not valid any more. Ask for a new one.',
            ])->withInput($request->only('email'));
        }

        return redirect()->route('login')->with('success', 'Your password was changed. Sign in with the new password.');
    }

    /**
     * Show email verification form
     */
    public function showEmailVerification()
    {
        $user = Auth::user();

        // If user doesn't have email_verified_at, show verification page
        if (!$user->isVerified()) {
            return view('auth.email-verification');
        }

        // If email is verified, redirect to dashboard
        return redirect()->route('dashboard');
    }

    /**
     * Handle registration
     */
    public function register(Request $request)
    {
        // Format phone number for consistent checking
        $formattedPhone = $this->formatPhoneNumber($request->phone_number);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|unique:users,username|min:3|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'phone_number' => ['required', 'string', 'regex:/^(0[0-9]{8,10}|\+60[0-9]{8,10})$/'],
            'password' => 'required|string|min:6|confirmed',
        ]);

        // Check if formatted phone number already exists
        if (User::where('phone_number', $formattedPhone)->exists()) {
            return back()->withErrors([
                'phone_number' => 'This phone number is already registered.',
            ])->withInput($request->except('password', 'password_confirmation'));
        }

        $smsVerification = app(\App\Services\SettingsService::class)->smsVerificationEnabled();
        $verifiedKey = \App\Services\OTPService::phoneVerifiedKey($formattedPhone);

        // With SMS sign-up turned on, the number must have been verified by SMS first
        if ($smsVerification && !\Illuminate\Support\Facades\Cache::get($verifiedKey)) {
            return back()->withErrors([
                'phone_number' => 'Phone number must be verified before registration.',
            ])->withInput($request->except('password', 'password_confirmation'));
        }

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'phone_number' => $formattedPhone,
            'password' => Hash::make($request->password),
            'license_key' => User::generateLicenseKey(),
            'phone_verified_at' => $smsVerification ? now() : null,
            // SMS sign-up is complete now; email sign-up waits for the email code
            'approved' => $smsVerification,
        ]);

        Auth::login($user);

        if ($smsVerification) {
            \Illuminate\Support\Facades\Cache::forget($verifiedKey);

            return redirect()->route('dashboard')->with('success', 'Account created. Welcome to LocaFam!');
        }

        $this->sendEmailVerificationOTP($user);

        return redirect()->route('email.verification')->with('success', 'Account created! We sent a verification code to your email address.');
    }

    /**
     * Format phone number for storage
     * Convert to +60 format for consistency
     */
    private function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove spaces and dashes
        $phoneNumber = preg_replace('/[\s\-]/', '', $phoneNumber);
        
        // If starts with 0, replace with +60
        if (str_starts_with($phoneNumber, '0')) {
            return '+60' . substr($phoneNumber, 1);
        }
        
        // If starts with 60, add +
        if (str_starts_with($phoneNumber, '60')) {
            return '+' . $phoneNumber;
        }
        
        // If already starts with +, return as is
        if (str_starts_with($phoneNumber, '+')) {
            return $phoneNumber;
        }
        
        // Default: assume Malaysian number and add +60
        return '+60' . $phoneNumber;
    }

    /**
     * Send the email verification code
     */
    private function sendEmailVerificationOTP(User $user): void
    {
        $code = app(\App\Services\OTPService::class)->generate($user->email, 'email');
        app(\App\Services\VerificationMailer::class)->sendCode($user->email, $code, $user->name);
    }

    /**
     * Handle logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect()->route('login');
    }

    /**
     * API Login - returns JSON with token
     */
    public function apiLogin(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $credentials = [
            'username' => $request->username,
            'password' => $request->password,
        ];

        // Token login for the app: checks the password without starting a web session
        $user = \App\Models\User::where('username', $credentials['username'])->first();

        if ($user && \Illuminate\Support\Facades\Hash::check($credentials['password'], $user->password)) {
            // Check if user can login (approved and not suspended)
            if (!$user->canLogin()) {
                
                if (!$user->isApproved()) {
                    return response()->json([
                        'error' => true,
                        'message' => 'Your account is pending approval. Please contact the administrator.',
                        'code' => 'ACCOUNT_PENDING_APPROVAL'
                    ], 403);
                }
                
                if ($user->isSuspended()) {
                    $reason = $user->suspended_reason ? " Reason: {$user->suspended_reason}" : '';
                    return response()->json([
                        'error' => true,
                        'message' => "Your account has been suspended.{$reason}",
                        'code' => 'ACCOUNT_SUSPENDED'
                    ], 403);
                }
            }
            
            // Parent login in the app: may read and control the family's phones
            $token = $user->createToken('parent-app', ['parent'])->plainTextToken;
            
            return response()->json([
                'success' => true,
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'name' => $user->name,
                    'email' => $user->email,
                    'license_key' => $user->license_key,
                    'is_admin' => $user->isAdmin(),
                ]
            ]);
        }

        return response()->json([
            'error' => true,
            'message' => 'Invalid credentials'
        ], 401);
    }
}