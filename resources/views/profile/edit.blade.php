@extends('layouts.app')

@section('content')

{{-- PAGE HEADER --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Profile</h2>

    @if ($user->pending_email)
        <div class="d-flex flex-wrap gap-2">

            {{-- RESEND CONFIRMATION --}}
            <form method="POST" action="{{ route('profile.email.resend') }}">
                @csrf

                <button type="submit" class="btn btn-primary">
                    Resend Confirmation Email
                </button>
            </form>

            {{-- CANCEL EMAIL CHANGE --}}
            <form method="POST" action="{{ route('profile.email.cancel') }}">
                @csrf
                @method('DELETE')

                <button type="submit" class="btn btn-danger">
                    Cancel Pending Email Change
                </button>
            </form>

        </div>
    @endif
</div>

{{-- SUCCESS MESSAGES --}}
@if (session('status') === 'profile-updated')
    <div class="alert alert-success" role="alert">
        Your profile has been updated successfully.
    </div>
@endif

@if (session('status') === 'email-changed')
    <div class="alert alert-success" role="alert">
        Your email address has been successfully updated.
    </div>
@endif

@if (session('status') === 'email-change-cancelled')
    <div class="alert alert-success" role="alert">
        Your pending email change has been cancelled.
    </div>
@endif

@if (session('status') === 'email-change-resent')
    <div class="alert alert-success" role="alert">
        A new confirmation email has been sent to
        <strong>{{ $user->pending_email }}</strong>.
    </div>
@endif

{{-- PENDING EMAIL CHANGE --}}
@if ($user->pending_email)
    <div class="alert alert-info" role="alert">
        <strong>Email Change Pending</strong>

        <div class="mt-2">
            A confirmation link has been sent to
            <strong>{{ $user->pending_email }}</strong>.
        </div>

        <div class="mt-2">
            Your current email address
            <strong>{{ $user->email }}</strong>
            remains active until you confirm the new address.
        </div>
    </div>
@endif

{{-- PERSONAL INFORMATION --}}
<form id="profileUpdateForm"
      method="POST"
      action="{{ route('profile.update') }}">
    @csrf
    @method('PATCH')

    <div class="card mb-4">
        <div class="card-header">
            Personal Information
        </div>

        <div class="card-body">

            {{-- NAME --}}
            <div class="mb-3">
                <label for="name" class="form-label">
                    Name
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-control"
                    value="{{ old('name', $user->name) }}"
                    required
                >
            </div>

            {{-- EMAIL --}}
            <div class="mb-3">
                <label for="email" class="form-label">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    value="{{ old('email', $user->email) }}"
                    autocomplete="off"
                    required
                >
            </div>

        </div>
    </div>

    {{-- PREFERENCES --}}
    <div class="card mb-4">
        <div class="card-header">
            Preferences
        </div>

        <div class="card-body">

            {{-- PREFERRED ROOT --}}
            <div class="mb-3">
                <label for="preferred_root_id" class="form-label">
                    Preferred Rollup Hierarchy
                </label>

                <select
                    id="preferred_root_id"
                    name="preferred_root_id"
                    class="form-select"
                >
                    <option value="">— None —</option>

                    @foreach ($rootRollups as $root)
                        <option
                            value="{{ $root->id }}"
                            @selected(old('preferred_root_id', $user->preferred_root_id) == $root->id)
                        >
                            {{ $root->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- FREEZE AFTER --}}
            <div class="mb-3">
                <label for="freeze_after" class="form-label">
                    Freeze Documents after (months)
                </label>

                <input
                    type="number"
                    id="freeze_after"
                    name="freeze_after"
                    class="form-control"
                    min="1"
                    max="120"
                    step="1"
                    value="{{ old('freeze_after', $user->freeze_after) }}"
                    required
                >
            </div>

        </div>
    </div>

    {{-- SAVE & CHANGE PASSWORD --}}
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <button type="submit" class="btn btn-primary">
            Save Changes
        </button>

        @if (!$user->pending_email)
            <a href="{{ route('password.change') }}"
               class="btn btn-secondary">
                Change Password
            </a>
        @endif
    </div>
</form>

{{-- TWO-FACTOR AUTHENTICATION --}}
<div class="card mt-4 mb-4">
    <div class="card-header">
        Two-Factor Authentication
    </div>

    <div class="card-body">

        @if (!$user->two_factor_secret)

            <p class="text-muted">
                Add an extra layer of security to your account
                using an authenticator app.
            </p>

            <form id="enableTwoFactorForm"
                  method="POST"
                  action="{{ route('two-factor.enable') }}">
                @csrf

                <button type="button"
                        class="btn btn-primary"
                        id="enableTwoFactorButton">
                    Enable Two-Factor Authentication
                </button>
            </form>

        @elseif (!$user->two_factor_confirmed_at)

            <div class="alert alert-warning">
                Two-factor authentication setup is pending confirmation.
            </div>

            <p>
                Scan this QR code with your authenticator app:
            </p>

            <div class="mb-3">
                {!! $user->twoFactorQrCodeSvg() !!}
            </div>

            <div class="mt-3">
                <p>
                    Can't scan the QR code? Copy the secret key 
                    manually to your authenticator app: 
                    {{ decrypt(auth()->user()->two_factor_secret) }}
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2 align-items-end">
                <form method="POST"
                      action="{{ route('two-factor.confirm') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="code" class="form-label">
                            Authentication Code
                        </label>

                        <input
                            type="text"
                            id="code"
                            name="code"
                            class="form-control"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            autocomplete="one-time-code"
                            autofocus
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Confirm Two-Factor Authentication
                    </button>
                </form>

                {{-- Cancel incomplete 2FA setup --}}
                <form id="cancelTwoFactorForm"
                      method="POST"
                      action="{{ route('two-factor.disable') }}"
                      class="mt-3">
                    @csrf
                    @method('DELETE')

                    <button type="button"
                            id="cancelTwoFactorButton"
                            class="btn btn-secondary">
                        Cancel 2FA Setup
                    </button>
                </form>
            </div>

        @else

            <div class="alert alert-success">
                Two-factor authentication is enabled.
            </div>

            <div class="d-flex flex-wrap gap-2">

                <a href="{{ route('profile.recovery-codes') }}"
                   class="btn btn-secondary">
                    Show Recovery Codes
                </a>

                <form id="disableTwoFactorForm"
                      method="POST"
                      action="{{ route('two-factor.disable') }}">
                    @csrf
                    @method('DELETE')

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-toggle="modal"
                            data-bs-target="#disableTwoFactorModal">
                        Disable Two-Factor Authentication
                    </button>
                </form>

            </div>

        @endif

    </div>
</div>

{{-- PASSKEYS --}}
<div class="card mt-4 mb-4">
    <div class="card-header">
        Passkeys
    </div>

    <div class="card-body">

        <p class="text-muted">
            Sign in securely without a password using
            Windows Hello, Face ID, or a password manager.
        </p>

        <div class="mb-3">
            <label for="passkeyName" class="form-label">
                Passkey Name
            </label>

            <input
                type="text"
                id="passkeyName"
                class="form-control"
                placeholder="e.g. My Laptop, My Phone, My Password Manager"
                maxlength="100"
            >
        </div>

        <button
            type="button"
            id="registerPasskeyButton"
            class="btn btn-primary"
        >
            Add Passkey
        </button>

        <div
            id="passkeyMessage"
            class="mt-3"
            role="status"
            aria-live="polite"
        ></div>

        {{-- REGISTERED PASSKEYS --}}
        <div class="mt-4">

            <h6>Registered Passkeys</h6>

            @if ($user->passkeys->isEmpty())

                <p class="text-muted">
                    No passkeys registered.
                </p>

            @else

                <table class="table table-hover">
                    <tbody>
                        @foreach ($user->passkeys as $passkey)
                            <tr>
                                <td class="ps-0">
                                    {{ $passkey->name }}

                                    <div class="text-muted small">
                                        Created:
                                        {{ $passkey->created_at?->format('d.m.Y H:i') }}
                                    </div>

                                    <div class="text-muted small">
                                        Last used:
                                        {{ $passkey->last_used_at
                                            ? $passkey->last_used_at->format('d.m.Y H:i')
                                            : 'Never' }}
                                    </div>
                                </td>

                                <td style="width: 1%; white-space: nowrap;">

                                    <form
                                        id="removePasskeyForm-{{ $passkey->id }}"
                                        method="POST"
                                        action="{{ route('passkey.destroy', $passkey) }}"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-secondary removePasskeyButton"
                                            data-form-id="removePasskeyForm-{{ $passkey->id }}"
                                        >
                                            Remove
                                        </button>
                                    </form>

                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            @endif

        </div>

    </div>
</div>

{{-- PASSWORD CONFIRMATION MODAL --}}
<div class="modal fade"
     id="confirmPasswordModal"
     tabindex="-1"
     aria-labelledby="confirmPasswordModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white">

            <div class="modal-header">
                <h5 class="modal-title"
                    id="confirmPasswordModalLabel">
                    Confirm Password
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>
            </div>

            <form id="confirmPasswordForm">

                <div class="modal-body">

                    <p>
                        For your security, please confirm
                        your password to continue.
                    </p>

                    <div id="passwordConfirmationError"
                         class="alert alert-danger d-none"
                         role="alert">
                    </div>

                    <div class="mb-3">
                        <label for="confirmationPassword"
                               class="form-label">
                            Password
                        </label>
                        
                        <input
                            type="text"
                            name="username"
                            value="{{ auth()->user()->email }}"
                            autocomplete="username"
                            hidden
                        >

                        <input
                            type="password"
                            id="confirmationPassword"
                            name="current_password"
                            class="form-control"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit"
                            class="btn btn-primary">
                        Confirm
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

{{-- DISABLE TWO-FACTOR AUTHENTICATION MODAL --}}
<div class="modal fade"
     id="disableTwoFactorModal"
     tabindex="-1"
     aria-labelledby="disableTwoFactorModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white">

            <div class="modal-header">
                <h5 class="modal-title"
                    id="disableTwoFactorModalLabel">
                    Disable Two-Factor Authentication
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>
            </div>

            <div class="modal-body">

                <p>
                    Are you sure you want to disable
                    two-factor authentication?
                </p>

                <p class="text-warning mb-0">
                    Your account will no longer require
                    an authentication code when signing in.
                    Your existing recovery codes will
                    become invalid.
                </p>

            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="button"
                        id="confirmDisableTwoFactor"
                        class="btn btn-danger">
                    Disable
                </button>

            </div>

        </div>
    </div>
</div>

@endsection


@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const passwordModalElement =
        document.getElementById('confirmPasswordModal');

    const disableModalElement =
        document.getElementById('disableTwoFactorModal');

    const passwordModal =
        bootstrap.Modal.getOrCreateInstance(passwordModalElement);
    
    const disableModal =
        bootstrap.Modal.getOrCreateInstance(disableModalElement);

    const confirmForm =
        document.getElementById('confirmPasswordForm');

    const password =
        document.getElementById('confirmationPassword');

    const error =
        document.getElementById('passwordConfirmationError');

    const confirmButton =
        confirmForm.querySelector('button[type="submit"]');

    const enableForm =
        document.getElementById('enableTwoFactorForm');

    const disableForm =
        document.getElementById('disableTwoFactorForm');

    const profileForm =
        document.getElementById('profileUpdateForm');

    const emailInput =
        document.getElementById('email');

    const originalEmail =
        @json($user->email);

    let pendingForm = null;
    let pendingAction = null;
    let confirmedAction = null;
    let openingPasswordModal = false;


    // ENABLE TWO-FACTOR AUTHENTICATION
    document.getElementById('enableTwoFactorButton')
        ?.addEventListener('click', function () {

            pendingForm = enableForm;

            passwordModal.show();
        });


    // DISABLE TWO-FACTOR AUTHENTICATION
    document.getElementById('confirmDisableTwoFactor')
        ?.addEventListener('click', function () {

            pendingForm = disableForm;
            openingPasswordModal = true;

            disableModal.hide();
        });


    // DISABLE MODAL CLOSED
    disableModalElement.addEventListener('hidden.bs.modal', function () {

        if (openingPasswordModal) {
            openingPasswordModal = false;
            passwordModal.show();
        } else {
            pendingForm = null;
        }

    });


    // PASSWORD MODAL OPENED
    passwordModalElement.addEventListener('shown.bs.modal', function () {
        password.focus();
    });

    // PASSWORD MODAL CLOSED
    passwordModalElement.addEventListener('hidden.bs.modal', async function () {

        pendingForm = null;
        pendingAction = null;

        password.value = '';
        error.classList.add('d-none');
        error.textContent = '';

        if (confirmedAction) {
            const action = confirmedAction;
            confirmedAction = null;

            await action();
        }
    });


    // PASSWORD CONFIRMATION
    confirmForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!pendingForm && !pendingAction) {
            return;
        }

        error.classList.add('d-none');
        confirmButton.disabled = true;

        try {
            const response = await fetch(
                "{{ route('password.confirm.store') }}",
                {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        password: password.value
                    })
                }
            );

            if (!response.ok) {
                throw new Error('Password confirmation failed.');
            }

            const data = await response.json();

            if (data.confirmed !== true) {
                throw new Error('Incorrect password.');
            }

            if (pendingAction) {
                confirmedAction = pendingAction;

                pendingAction = null;
                pendingForm = null;

                passwordModal.hide();
            } else {
                pendingForm.submit();
            }

        } catch (e) {
            error.textContent = e.message;
            error.classList.remove('d-none');
            password.focus();

        } finally {
            confirmButton.disabled = false;
        }
    });

    // PROFILE UPDATE
    profileForm.addEventListener('submit', function (event) {

        const emailChanged =
            emailInput.value.trim() !== originalEmail;

        if (!emailChanged) {
            return;
        }

        event.preventDefault();

        pendingForm = profileForm;

        passwordModal.show();
    });
    
    // CANCEL INCOMPLETE TWO-FACTOR SETUP
    document.getElementById('cancelTwoFactorButton')
        ?.addEventListener('click', function () {

            pendingForm = document.getElementById('cancelTwoFactorForm');

            passwordModal.show();
        });    

    // REGISTER PASSKEY
    document.getElementById('registerPasskeyButton')
        ?.addEventListener('click', function () {

            const nameInput = document.getElementById('passkeyName');
            const message = document.getElementById('passkeyMessage');

            const name = nameInput.value.trim();

            message.textContent = '';
            message.className = 'mt-3';

            if (!name) {
                message.textContent = 'Please enter a passkey name.';
                message.classList.add('text-danger');
                nameInput.focus();
                return;
            }

            pendingForm = null;

            pendingAction = async function () {

                try {
                    await window.Passkeys.register({ name });

                    window.location.reload();

                } catch (error) {

                    console.error(error);

                    message.textContent =
                        error.message || 'Passkey registration failed.';

                    message.classList.add('text-danger');
                }
            };

            passwordModal.show();
        });
        
    // REMOVE PASSKEY
    document.querySelectorAll('.removePasskeyButton')
        .forEach(button => {

            button.addEventListener('click', function () {

                const formId = this.dataset.formId;

                pendingAction = null;

                pendingForm = document.getElementById(formId);

                passwordModal.show();

            });

        });        
});

</script>
@endsection