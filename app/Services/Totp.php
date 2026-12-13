<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class Totp
{
    public function __construct(private Google2FA $engine = new Google2FA) {}

    public function secret(): string
    {
        return $this->engine->generateSecretKey(32);
    }

    public function qr(string $secret, string $email, string $issuer): string
    {
        $uri = $this->engine->getQRCodeUrl($issuer, $email, $secret);

        return (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd)))->writeString($uri);
    }

    public function check(string $secret, string $code): bool
    {
        return $this->engine->verifyKey($secret, preg_replace('/\s+/', '', $code), 1) !== false;
    }

    /** @return array{plain: string[], hashed: string[]} */
    public function recoveryCodes(): array
    {
        $plain = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));

        return ['plain' => $plain, 'hashed' => array_map(fn ($c) => Hash::make($c), $plain)];
    }

    /** Accepts a TOTP code once, or consumes a recovery code. */
    public function verify(User $user, string $code): bool
    {
        $code = trim($code);
        if (preg_match('/^\d{6}$/', $code)) {
            $step = $this->engine->verifyKeyNewer($user->totp_secret, $code, $user->totp_last_step ?? 0, 1);
            if ($step === false) {
                return false;
            }
            $user->forceFill(['totp_last_step' => $step === true ? $this->engine->getTimestamp() : $step])->save();

            return true;
        }
        $codes = $user->recovery_codes ?? [];
        foreach ($codes as $i => $hash) {
            if (Hash::check(Str::lower($code), $hash)) {
                unset($codes[$i]);
                $user->forceFill(['recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}
