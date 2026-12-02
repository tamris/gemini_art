<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnforceDailySessionCutoff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $demoUsers = app()->environment(['local', 'testing'])
            ? User::with('branch')->get()
            : collect();

        return view('auth.login', compact('demoUsers'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if ($user && ! $user->is_active) {
            return back()->withErrors([
                'email' => 'Akun staf ini telah dinonaktifkan oleh Owner.',
            ])->onlyInput('email');
        }

        if (Auth::attempt(array_merge($credentials, ['is_active' => true]), $request->boolean('remember'))) {
            $request->session()->regenerate();
            $this->stampSessionLoginTime($request);

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali, ' . Auth::user()->name . '!');
        }

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function quickLogin(Request $request)
    {
        if (!app()->environment(['local', 'testing'])) {
            abort(404);
        }

        $request->validate(['user_id' => 'required|exists:users,id']);
        $user = User::findOrFail($request->user_id);

        if (!$user->is_active) {
            return back()->withErrors([
                'email' => 'Akun staf ini telah dinonaktifkan oleh Owner.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $this->stampSessionLoginTime($request);

        return redirect()->route('dashboard')
            ->with('success', 'Berhasil beralih akun sebagai: ' . $user->name . ' (' . strtoupper($user->role) . ')');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'Anda telah keluar dari sistem.');
    }

    protected function stampSessionLoginTime(Request $request): void
    {
        $tz = (string) config('session.daily_cutoff_timezone', 'Asia/Jakarta');
        $request->session()->put(
            EnforceDailySessionCutoff::SESSION_LOGIN_KEY,
            Carbon::now($tz)->timestamp
        );
    }
}
