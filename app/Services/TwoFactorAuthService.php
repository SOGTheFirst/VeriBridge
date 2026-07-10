<?php

namespace App\Services;

use Exception;

class TwoFactorAuthService
{
    public function generateSecretKey(int $length = 16): string
    {
        $validChars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        
        for ($i = 0; $i < $length; $i++) {
            $secret .= $validChars[random_int(0, strlen($validChars) - 1)];
        }
        
        return $secret;
    }
    public function getCurrentOtp(string $secret): string
    {
        return $this->getOtp($secret, $this->getTimeSlice());
    }
    public function verifyCode(string $secret, string $code, int $discrepancy = 2): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        
        if (strlen($code) !== 6 || !ctype_digit($code)) {
            return false;
        }
        $currentTimeSlice = $this->getTimeSlice();
        for ($i = -$discrepancy; $i <= $discrepancy; ++$i) {
            $calculatedCode = $this->getOtp($secret, $currentTimeSlice + $i);
            if ($this->timingSafeEquals($calculatedCode, $code)) {
                return true;
            }
        }

        return false;
    }
    public function getQrCodeUrl(string $secret, string $email, string $issuer = null): string
    {
        $issuer = $issuer ?? main('sitename') ?? 'VeriBridge';
        $issuer = preg_replace('/[^a-zA-Z0-9]/', '', $issuer);
        if (empty($issuer)) {
            $issuer = 'VeriBridge';
        }
        $labelEmail = rawurlencode($email);
        return "otpauth://totp/{$labelEmail}?secret={$secret}&issuer={$issuer}";
    }
    public function getQrCodeSvg(string $secret, string $email): string
    {
        $imgUrl = $this->getQrCodeImageUrl($secret, $email);
        return '<img src="' . e($imgUrl) . '" alt="2FA QR Code" width="200" height="200" style="display:block;">';
    }
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = $this->generateRecoveryCode();
        }
        return $codes;
    }
    private function generateRecoveryCode(): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        $code = '';
        for ($i = 0; $i < 10; $i++) {
            if ($i === 5) {
                $code .= '-';
            }
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $code;
    }
    public function verifyRecoveryCode($user, string $code): bool
    {
        $recoveryCodes = $user->two_factor_recovery_codes ?? [];
        foreach ($recoveryCodes as $index => $storedCode) {
            if (hash_equals($storedCode, $code)) {
                unset($recoveryCodes[$index]);
                $user->update([
                    'two_factor_recovery_codes' => array_values($recoveryCodes)
                ]);
                return true;
            }
        }
        
        return false;
    }
    private function getTimeSlice(): int
    {
        return (int) floor(time() / 30);
    }
    private function getOtp(string $secret, int $timeSlice): string
    {
        $secretKey = $this->base32Decode($secret);
        if (PHP_INT_SIZE >= 8) {
            $time = pack('J', $timeSlice);
        } else {
            $high = ($timeSlice & 0xFFFFFFFF00000000) >> 32;
            $low = $timeSlice & 0xFFFFFFFF;
            $time = pack('N2', $high, $low);
        }
        $hash = hash_hmac('sha1', $time, $secretKey, true);
        $offset = ord($hash[19]) & 0x0F;
        $code = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        ) % 1000000;
        return str_pad((string) $code, 6, '0', STR_PAD_LEFT);
    }
    public function base32Decode(string $input): string
    {
        $map = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $input = strtoupper($input);
        $input = str_replace('=', '', $input);
        
        $binary = '';
        foreach (str_split($input) as $char) {
            $index = strpos($map, $char);
            if ($index === false) {
                continue;
            }
            $binary .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
        }
        
        $output = '';
        foreach (str_split($binary, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }
        
        return $output;
    }
    private function timingSafeEquals(string $known, string $user): bool
    {
        return hash_equals($known, $user);
    }
    public function getQrCodeImageUrl(string $secret, string $email): string
    {
        $url = $this->getQrCodeUrl($secret, $email);
        return 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&ecc=M&data=' . urlencode($url);
    }
}
