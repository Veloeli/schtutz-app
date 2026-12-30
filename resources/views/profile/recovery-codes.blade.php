@extends('layouts.app')

@section('content')

<h2 class="mb-4">Recovery Codes</h2>

<div class="card mb-4">
    <div class="card-body">

        <p>
            Store these recovery codes in a safe place.
            Each code can only be used once.
        </p>

        {{-- RECOVERY CODES --}}
        <div class="bg-light border rounded p-3 mb-3 text-dark">
            @foreach ($codes as $code)
                <div class="font-monospace">
                    {{ $code }}
                </div>
            @endforeach
        </div>

        {{-- ACTIONS --}}
        <div class="d-flex flex-wrap gap-2 align-items-center">

            <button type="button"
                    class="btn btn-primary"
                    id="copyRecoveryCodes">
                Copy All
            </button>

            <button type="button"
                    class="btn btn-secondary"
                    data-bs-toggle="modal"
                    data-bs-target="#regenerateRecoveryCodesModal">
                Regenerate Recovery Codes
            </button>

            <a href="{{ route('profile.edit') }}"
               class="btn btn-secondary ms-auto">
                Back to Profile
            </a>

        </div>

    </div>
</div>

{{-- REGENERATE RECOVERY CODES MODAL --}}
<div class="modal fade"
     id="regenerateRecoveryCodesModal"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white">

            <div class="modal-header">
                <h5 class="modal-title">
                    Regenerate Recovery Codes
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>
            </div>

            <div class="modal-body">
                <p>
                    Generate new recovery codes?
                </p>

                <p class="text-warning mb-0">
                    Existing recovery codes will become invalid.
                </p>
            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <form method="POST"
                      action="{{ route('two-factor.regenerate-recovery-codes') }}">
                    @csrf

                    <button type="submit" class="btn btn-danger">
                        Regenerate
                    </button>
                </form>

            </div>

        </div>
    </div>
</div>

@endsection

@section('scripts')

<script>
document.getElementById('copyRecoveryCodes').addEventListener('click', async function () {
    const codes = @json(array_values($codes));

    try {
        await navigator.clipboard.writeText(codes.join('\n'));

        this.textContent = 'Copied!';
        setTimeout(() => this.textContent = 'Copy All', 2000);
    } catch (error) {
        alert('Unable to copy recovery codes.');
    }
});
</script>

@endsection
