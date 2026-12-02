<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceDailySessionCutoff
{
    public const SESSION_LOGIN_KEY = 'auth_logged_in_at';

    /**
     * Enforce account active status and daily scheduled session expiration (default 05:00 WIB).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // 1. Immediately kick out deactivated staff even if they hold an existing session
        if ($user->is_active === false) {
            return $this->terminateSession(
                $request,
                'Akun staf Anda telah dinonaktifkan oleh Owner.',
                'error'
            );
        }

        // 2. Enforce daily session cutoff (e.g., 05:00 WIB)
        if (!config('session.daily_cutoff_enabled', true)) {
            return $next($request);
        }

        $tz = (string) config('session.daily_cutoff_timezone', 'Asia/Jakarta');
        $cutoffTime = (string) config('session.daily_cutoff_time', '05:00');
        $now = Carbon::now($tz);

        [$hour, $minute] = $this->parseCutoffTime($cutoffTime);
        $todayCutoff = $now->copy()->setTime($hour, $minute, 0);
        $lastCutoff = $now->greaterThanOrEqualTo($todayCutoff)
            ? $todayCutoff
            : $todayCutoff->copy()->subDay();

        $loggedInAt = $request->session()->get(self::SESSION_LOGIN_KEY);

        // If the user came back via a persistent "Remember Me" cookie without an active
        // post-cutoff login timestamp in session, force a fresh login for daily security.
        if ($loggedInAt === null && Auth::viaRemember()) {
            return $this->terminateSession(
                $request,
                "Sesi harian ({$cutoffTime} WIB) telah berakhir demi keamanan. Silakan login kembali.",
                'info'
            );
        }

        // For sessions created prior to enabling this middleware (or actingAs in tests),
        // stamp the current timestamp once so they cleanly expire at the next daily cutoff.
        if ($loggedInAt === null) {
            $request->session()->put(self::SESSION_LOGIN_KEY, $now->timestamp);
            return $next($request);
        }

        if ((int) $loggedInAt < $lastCutoff->timestamp) {
            return $this->terminateSession(
                $request,
                "Sesi harian ({$cutoffTime} WIB) telah berakhir demi keamanan. Silakan login kembali.",
                'info'
            );
        }

        return $next($request);
    }

    /**
     * Parse HH:MM cutoff string safely, falling back to 05:00.
     *
     * @return array{0: int, 1: int}
     */
    protected function parseCutoffTime(string $time): array
    {
        if (preg_match('/^(\d{1,2}):(\d{2})$/', trim($time), $matches)) {
            $hour = max(0, min(23, (int) $matches[1]));
            $minute = max(0, min(59, (int) $matches[2]));
            return [$hour, $minute];
        }

        return [5, 0];
    }

    /**
     * Log out the user, rotate remember token, invalidate session, and redirect or return 401 JSON.
     */
    protected function terminateSession(Request $request, string $message, string $flashType = 'info'): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'session_expired' => true,
                'message' => $message,
                'redirect' => route('login'),
            ], 401);
        }

        return redirect()->route('login')->with($flashType, $message);
    }
}
