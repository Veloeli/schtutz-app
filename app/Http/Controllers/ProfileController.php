<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Rollup;

use App\Http\Requests\ProfileUpdateRequest;
use App\Notifications\VerifyPendingEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Illuminate\Support\Facades\Notification;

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
            'freeze_after'      => 'required|integer|between:1,120',
        ]);

        $user = $request->user();

        // Check whether the email address has changed
        $emailChanged = $validated['email'] !== $user->email;

        // Update ordinary profile attributes
        $user->fill(
            \Illuminate\Support\Arr::except($validated, [
                'email',
                'pending_email',
                'current_password',
            ])
        );

        $user->preferred_root_id = $request->preferred_root_id;
        $user->freeze_after = $request->freeze_after;

        // Handle email change separately
        if ($emailChanged) {
            $user->pending_email = $validated['email'];
        }

        $user->save();

        // Send confirmation only when a new address was requested
        if ($emailChanged) {
            Notification::route('mail', $user->pending_email)
                ->notify(new VerifyPendingEmail(
                    $user->id,
                    $user->email,
                    $user->pending_email
                ));

            return Redirect::route('profile.edit')
                ->with('status', 'email-change-pending');
        }

        return Redirect::route('profile.edit')
            ->with('status', 'profile-updated');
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

    public function verifyEmail(
        Request $request,
        int $id,
        string $hash
    ): RedirectResponse {
        $user = $request->user();

        // The verification link must belong to the logged-in user
        abort_unless($user->id === $id, 403);

        return DB::transaction(function () use ($user, $hash) {

            // Reload and lock the user during the email change
            $user = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            // An email change must be pending
            abort_unless($user->pending_email, 403);

            // The link must match the currently pending email
            abort_unless(
                hash_equals(
                    sha1($user->pending_email),
                    $hash
                ),
                403
            );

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

            // Confirm and activate the new email address
            $user->email = $user->pending_email;
            $user->pending_email = null;
            $user->email_verified_at = now();

            $user->save();

            return Redirect::route('profile.edit')
                ->with('status', 'email-changed');
        });
    }

    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->pending_email) {
            $user->pending_email = null;
            $user->save();
        }

        return Redirect::route('profile.edit')
            ->with('status', 'email-change-cancelled');
    }
}
