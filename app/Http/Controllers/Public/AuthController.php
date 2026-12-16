<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Autentikasi tamu (route #4–#12).
 * Semua data akun baru berrole `guest`; akun staf hanya dibuat lewat seeder/admin.
 */
class AuthController extends Controller
{
    /** GET /login */
    public function showLogin(Request $request): View
    {
        if (! $request->session()->has('url.intended')) {
            $referer = (string) $request->headers->get('referer', '');
            if ($referer !== '') {
                $parsed = parse_url($referer);
                $host = $parsed['host'] ?? null;
                $path = $parsed['path'] ?? '/';

                $isSameHost = $host === null || strcasecmp($host, $request->getHost()) === 0;
                $isIgnoredPath = preg_match(
                    '#^/(login|register|forgot-password|reset-password|logout|api|dashboard|admin|receptionist|housekeeping)(/|$)#i',
                    $path
                ) === 1;

                if ($isSameHost && ! $isIgnoredPath) {
                    $request->session()->put('url.intended', $referer);
                }
            }
        }

        return view('auth.login');
    }

    /** POST /login */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Cegah session fixation setelah login berhasil.
        $request->session()->regenerate();

        $user = $request->user();
        $isStaff = $user && in_array($user->role, [
            User::ROLE_ADMIN,
            User::ROLE_RECEPTIONIST,
            User::ROLE_HOUSEKEEPING,
        ], true);

        if ($isStaff) {
            $intended = (string) $request->session()->pull('url.intended', '');
            $intendedPath = (string) (parse_url($intended, PHP_URL_PATH) ?: '');
            if ($intendedPath !== '' && preg_match('#^/(dashboard|admin|receptionist|housekeeping)(/|$)#i', $intendedPath) === 1) {
                return redirect()->to($intended);
            }

            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('my.bookings.index'));
    }

    /** GET /register */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /** POST /register */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_GUEST,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('my.bookings.index')
            ->with('success', 'Akun berhasil dibuat. Selamat datang, '.$user->name.'!');
    }

    /** GET /forgot-password */
    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    /** POST /forgot-password */
    public function sendReset(ForgotPasswordRequest $request): RedirectResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', 'Tautan reset password sudah dikirim ke email Anda.');
        }

        $message = match ($status) {
            Password::INVALID_USER => 'Email tidak terdaftar pada sistem kami.',
            Password::RESET_THROTTLED => 'Tautan baru saja dikirim. Tunggu beberapa saat sebelum mencoba lagi.',
            default => 'Tautan reset password gagal dikirim. Coba lagi.',
        };

        return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
    }

    /** GET /reset-password/{token} */
    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    /** POST /reset-password */
    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Password berhasil diperbarui. Silakan masuk.')
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
    }

    /** POST /logout */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah keluar.');
    }
}
