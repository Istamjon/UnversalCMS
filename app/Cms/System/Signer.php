<?php

namespace App\Cms\System;

/** Tema va yangilanish paketlari uchun ed25519 imzo. */
class Signer
{
    /** @param array<string, string> $hashes fayl => sha256 */
    public static function canonical(array $hashes): string
    {
        ksort($hashes, SORT_STRING);
        $out = '';
        foreach ($hashes as $file => $hash) {
            $out .= $hash.'  '.$file."\n";
        }

        return $out;
    }

    public function verify(string $message, string $signature, ?string $publicKey = null): bool
    {
        $key = base64_decode($publicKey ?? (string) config('cms.public_key'), true);
        $sig = base64_decode($signature, true);

        return function_exists('sodium_crypto_sign_verify_detached')
            && is_string($key) && strlen($key) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            && is_string($sig) && strlen($sig) === SODIUM_CRYPTO_SIGN_BYTES
            && sodium_crypto_sign_verify_detached($sig, $message, $key);
    }

    public function sign(string $message, string $privateKey): string
    {
        return base64_encode(sodium_crypto_sign_detached($message, (string) base64_decode(trim($privateKey), true)));
    }
}
