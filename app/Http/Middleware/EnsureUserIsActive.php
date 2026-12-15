<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use App\Services\LogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log as LaravelLog;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function __construct(
        protected LogService $logService,
    ) {}

    /**
     * Enforce active account status for both Web sessions and Sanctum API requests (SEC-03).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->status !== 'banned') {
            return $next($request);
        }

        try {
            $this->logService->warningLog(
                'Security',
                "Force-logged out banned user @{$user->username} (ID: {$user->id})",
                ['user_id' => $user->id]
            );
        } catch (\Throwable $e) {
            LaravelLog::warning('Failed to record forced logout audit log for banned user.', [
                'user_id' => $user->id,
                'exception' => $e->getMessage(),
            ]);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            $user->currentAccessToken()?->delete();

            return ResponseHelper::error(
                'Your account has been suspended. Please contact an administrator.',
                Response::HTTP_FORBIDDEN,
            );
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('admin.login')->withErrors([
            'email' => 'Your account has been suspended. Please contact an administrator.',
        ]);
    }
}
