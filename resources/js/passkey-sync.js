export async function syncPasskeyUserDetails() {
    if (
        typeof PublicKeyCredential === 'undefined' ||
        typeof PublicKeyCredential.signalCurrentUserDetails !== 'function'
    ) {
        return;
    }

    try {
        const response = await fetch('/user/passkeys/sync-details', {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            return;
        }

        const details = await response.json();

        await PublicKeyCredential.signalCurrentUserDetails({
            rpId: details.rpId,
            userId: details.userId,
            name: details.name,
            displayName: details.displayName,
        });

    } catch (error) {
        console.debug('Passkey synchronization skipped:', error);
    }
}