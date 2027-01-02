<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Rollup;
use App\Models\User;
use App\Notifications\VerifyPendingEmail;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $rootRollups = Rollup::roots()->get();

        return view('profile.edit', [
            'user' => $request->user(),
            'rootRollups' => $rootRollups,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->validate([
            'preferred_root_id' => 'nullable|exists:rollups,id',
            'freeze_after' => 'required|integer|between:1,120',
        ]);

        $user = $request->user();

        // Check whether a new email change is requested
        $pendingEmailChanged =
            $validated['email'] !== $user->email
            && $validated['email'] !== $user->pending_email;
            
        // Require recent password confirmation for email changes
        if ($pendingEmailChanged) {
            $response = app(\Illuminate\Auth\Middleware\RequirePassword::class)
                ->handle(
                    $request,
                    fn ($request) => null
                );

            if ($response !== null) {
                return $response;
            }
        }

        // Update ordinary profile attributes
        $user->fill(
            Arr::except($validated, [
                'email',
                'pending_email',
                'pending_email_token',
                'current_password',
            ])
        );

        $user->preferred_root_id = $request->preferred_root_id;
        $user->freeze_after = $request->freeze_after;

        // Create a new email change request
        if ($pendingEmailChanged) {
            $user->pending_email = $validated['email'];
            $user->pending_email_token = Str::random(64);
        }

        $user->save();

        // Send confirmation only for a new request
        if ($pendingEmailChanged) {
            Notification::route('mail', $user->pending_email)
                ->notify(new VerifyPendingEmail(
                    $user->id,
                    $user->name,
                    $user->email,
                    $user->pending_email,
                    $user->pending_email_token
                ));

            return Redirect::route('profile.edit')
                ->with('status', 'email-change-pending');
        }

        return Redirect::route('profile.edit')
            ->with('status', 'profile-updated');
    }

    /**
     * Confirm a pending email address change.
     */
    public function verifyEmail(
        Request $request,
        int $id,
        string $hash
    ): RedirectResponse {
        $user = $request->user();

        // The link must belong to the authenticated user
        if ((int) $user->id !== $id) {
            return Redirect::route('profile.edit')
                ->with(
                    'error',
                    'This confirmation link cannot be used with the current account.'
                );
        }

        return DB::transaction(function () use ($user, $hash, $request) {

            // Lock the user during confirmation
            $user = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            // A pending change must exist
            if (!$user->pending_email) {
                return Redirect::route('profile.edit')
                    ->with(
                        'error',
                        'This confirmation link has already been used or is no longer valid.'
                    );
            }

            // Verify the pending email address
            if (!hash_equals(
                sha1($user->pending_email),
                $hash
            )) {
                return Redirect::route('profile.edit')
                    ->with(
                        'error',
                        'This confirmation link is no longer valid.'
                    );
            }

            // Verify the unique change token
            $changeToken = $request->query('change');

            if (
                !is_string($changeToken)
                || !$user->pending_email_token
                || !hash_equals(
                    $user->pending_email_token,
                    $changeToken
                )
            ) {
                return Redirect::route('profile.edit')
                    ->with(
                        'error',
                        'This confirmation link is no longer valid.'
                    );
            }

            // The new email must still be available
            $emailExists = User::where('email', $user->pending_email)
                ->whereKeyNot($user->id)
                ->exists();

            if ($emailExists) {
                return Redirect::route('profile.edit')
                    ->withErrors([
                        'email' => 'This email address is already in use.',
                    ]);
            }

            // Activate the confirmed email address
            $user->email = $user->pending_email;
            $user->email_verified_at = now();

            // Clear the completed change request
            $user->pending_email = null;
            $user->pending_email_token = null;

            $user->save();
            
            // Raise the flag for passkey change
            session()->put('passkey_sync_pending', true);

            return Redirect::route('profile.edit')
                ->with('status', 'email-changed');
        });
    }

    /**
     * Cancel a pending email address change.
     */
    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->pending_email || $user->pending_email_token) {
            $user->pending_email = null;
            $user->pending_email_token = null;

            $user->save();
        }

        return Redirect::route('profile.edit')
            ->with('status', 'email-change-cancelled');
    }

    /**
     * Resend the pending email confirmation.
     */
    public function resendEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user->pending_email) {
            return Redirect::route('profile.edit')
                ->with(
                    'error',
                    'There is no pending email change.'
                );
        }

        // Support existing requests without a change token
        if (!$user->pending_email_token) {
            $user->pending_email_token = Str::random(64);
            $user->save();
        }

        // Preserve the existing token when resending
        Notification::route('mail', $user->pending_email)
            ->notify(new VerifyPendingEmail(
                $user->id,
                $user->name,
                $user->email,
                $user->pending_email,
                $user->pending_email_token
            ));

        return Redirect::route('profile.edit')
            ->with('status', 'email-change-resent');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}