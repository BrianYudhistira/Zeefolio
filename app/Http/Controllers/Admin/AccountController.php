<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteAccountRequest;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Mail\VerifyEmailLink;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\ImageOptimizationService;
use App\Services\LogService;
use App\Services\RolePermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log as LaravelLog;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function __construct(
        protected LogService $logService,
        protected ImageOptimizationService $imageOptimizationService,
        protected AccountDeletionService $accountDeletionService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Admin/Account/Index', [
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => RolePermissionService::primaryRoleName($user),
                'status' => $user->status,
                'photo_url' => $user->photo_url,
                'has_photo' => (bool) $user->photo_path,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
                'created_at' => $user->created_at?->toISOString(),
            ],
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $disk = Storage::disk('public');
        $oldPhotoPath = $user->photo_path;
        $nextPhotoPath = $oldPhotoPath;
        $newUploadedPhotoPath = null;
        $oldPhotoToDelete = null;

        DB::beginTransaction();

        try {
            if ($request->boolean('remove_photo') && $oldPhotoPath) {
                if (! str_starts_with($oldPhotoPath, 'http')) {
                    $oldPhotoToDelete = $oldPhotoPath;
                }
                $nextPhotoPath = null;
            }

            if ($request->hasFile('photo')) {
                $newUploadedPhotoPath = $this->imageOptimizationService->storeOptimizedWebp(
                    $request->file('photo'),
                    'users/photos',
                    512,
                    512,
                    82,
                    'public'
                );

                if (! $newUploadedPhotoPath) {
                    throw new \RuntimeException('Failed to store uploaded profile photo.');
                }

                if ($oldPhotoPath && ! str_starts_with($oldPhotoPath, 'http')) {
                    $oldPhotoToDelete = $oldPhotoPath;
                }

                $nextPhotoPath = $newUploadedPhotoPath;
            }

            $emailChanged = $validated['email'] !== $user->email;

            $user->update([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'photo_path' => $nextPhotoPath,
                'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($newUploadedPhotoPath) {
                $disk->delete($newUploadedPhotoPath);
            }

            throw $e;
        }

        if ($oldPhotoToDelete) {
            $disk->delete($oldPhotoToDelete);
        }

        $this->logService->infoLog(
            'Users',
            'Updated account profile' . ($emailChanged ? ' (email changed, re-verification required)' : '')
        );

        return redirect()->back()->with('success', 'Account profile updated successfully.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        try {
            Auth::logoutOtherDevices($validated['password']);
        } catch (\Throwable) {
            // Ignore if session guard does not support logoutOtherDevices in current context
        }

        $this->logService->infoLog('Users', 'Updated account password');

        return redirect()->back()->with('success', 'Password updated successfully.');
    }

    public function sendVerification(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->back()->with('success', 'Your email address is already verified.');
        }

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        try {
            Mail::to($user->email)->send(new VerifyEmailLink($url, $user->name));
            $this->logService->infoLog('Auth', "Sent email verification link to {$user->email}");

            return redirect()->back()->with('success', 'Verification link sent to ' . $user->email . '.');
        } catch (\Throwable $e) {
            $this->logService->errorLog('Auth', "Failed to send verification email to {$user->email}: " . $e->getMessage());

            return redirect()->back()->with('error', 'Failed to send verification email. Please check your mail configuration.');
        }
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->email), $hash)) {
            abort(403, 'Invalid verification link.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();

            LaravelLog::info('[Auth] Email verified successfully', [
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => $request->ip(),
            ]);
        }

        return redirect()
            ->route($request->user() ? 'admin.account.index' : 'admin.login')
            ->with('success', 'Email verified successfully!');
    }

    public function destroy(DeleteAccountRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->accountDeletionService->isLastSuperAdmin($user)) {
            $this->logService->warningLog('Users', 'Blocked attempt to delete the only Super Admin account');

            return redirect()->back()->with('error', 'Cannot delete the only Super Admin account.');
        }

        $userId = $user->id;
        $username = $user->username;
        $email = $user->email;
        $primaryRole = RolePermissionService::primaryRoleName($user);

        $this->accountDeletionService->deleteAccount($user);

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        LaravelLog::warning('[Users] Account permanently deleted', [
            'user_id' => $userId,
            'username' => $username,
            'email' => $email,
            'role' => $primaryRole,
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('admin.login')->with('success', 'Your account has been permanently deleted.');
    }
}
