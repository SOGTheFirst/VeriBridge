<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * TOTP-based two-factor authentication service.
 *
 * Generates and verifies time-based one-time passwords (TOTP) compatible
 * with Google Authenticator and similar apps. Secrets are stored encrypted
 * against the user record. Session flag is set after a successful challenge.
 */
class TwoFactorAuthService
{
    public function generateSecret(): string
    {
        // Generate a new Base32 TOTP secret
        // ...
    }

    public function generateQrCodeUrl(User $user, string $secret): string
    {
        // Return an otpauth:// URI for QR code display during setup
        // ...
    }

    public function verify(User $user, string $code): bool
    {
        // Validate $code against user's stored secret with ±1 window tolerance
        // ...
    }

    public function enable(User $user, string $secret): void
    {
        // Store encrypted secret, set two_factor_enabled = true on the user
        // ...
    }

    public function disable(User $user): void
    {
        // Clear the stored secret and disable 2FA for the user
        // ...
    }

    public function markChallengeComplete(User $user): void
    {
        // Write session flag consumed by RequireTwoFactor middleware
        // ...
    }
}
