<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\AuthService;
use App\Services\LogService;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService,
        protected LogService $logService,
    ) {}

    public function loginView(): Response
    {
        return Inertia::render('Admin/Auth/Login');
    }

    public function registerView(): Response
    {
        return Inertia::render('Admin/Auth/Register');
    }

    public function login(LoginRequest $request): SymfonyResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);
        $remember = $request->boolean('remember');

        try {
            $this->authService->attemptLogin($credentials, $remember);

            if ($request->hasSession()) {
                $request->session()->regenerate();
            }

            $this->logService->infoLog(
                'Auth',
                $remember ? 'Success: Admin logged in with remember me' : 'Success: Admin logged in',
            );

            return Inertia::location(redirect()->intended(route('admin.dashboard'))->getTargetUrl());
        } catch (AuthenticationException $e) {
            $isSuspended = $e->getMessage() === 'Your account has been suspended.';

            $this->logService->warningLog(
                'Auth',
                $isSuspended
                    ? 'Suspended account login attempt for email: '.$credentials['email']
                    : 'Failed admin login attempt for email: '.$credentials['email'],
            );

            return back()
                ->withErrors([
                    'email' => $isSuspended
                        ? 'Your account has been suspended. Please contact an administrator.'
                        : 'Invalid email or password.',
                ])
                ->onlyInput('email');
        }
    }

    public function register(RegisterRequest $request): SymfonyResponse
    {
        $this->authService->register(
            $request->safe()->except(['photo']),
            $request->file('photo'),
        );

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $this->logService->infoLog('Auth', 'Success: New admin user registered');

        return Inertia::location(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($request->user()) {
            $this->logService->infoLog('Auth', 'Success: Admin user logged out');
        }

        $this->authService->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('admin.login');
    }
}