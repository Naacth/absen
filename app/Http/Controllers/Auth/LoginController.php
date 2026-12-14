<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->auditLogger->log(
                eventType: 'login_failed',
                description: "Percobaan login gagal untuk email {$credentials['email']}.",
                severity: 'warning',
                metadata: ['email' => $credentials['email']],
                request: $request,
            );

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau password tidak sesuai.']);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            return back()->withErrors(['email' => 'Akun Anda sedang dinonaktifkan oleh Admin SPPG.']);
        }

        if ($user->isPj() && ! $user->canActAsPjNow()) {
            Auth::logout();
            $msg = $user->is_backup_pj && ! $user->is_backup_active
                ? 'Akun PJ Cadangan Anda belum diaktifkan. Hubungi Admin/Koordinator SPPG untuk mengaktifkan akses cadangan.'
                : 'Akun PJ Anda belum memiliki divisi aktif.';

            return back()->withErrors(['email' => $msg]);
        }

        $request->session()->regenerate();

        $this->auditLogger->log(
            eventType: $user->isAdmin() ? 'admin_login' : 'pj_login',
            description: "{$user->name} ({$user->role}) berhasil login.",
            user: $user,
            divisionId: $user->division_id,
            request: $request,
        );

        return $this->redirectByRole($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->auditLogger->log(
                eventType: 'logout',
                description: "{$user->name} keluar dari sistem.",
                user: $user,
                divisionId: $user->division_id,
                request: $request,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return $user->isAdmin()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('pj.dashboard'));
    }
}
