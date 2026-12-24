<?php

namespace App\Services;

use Elliptic\EC;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use kornrunner\Keccak;

class WalletSignatureService
{
    public const CHALLENGE_SESSION_KEY = 'wallet_sign_challenge';

    public const LOGIN_NONCE_SESSION_KEY = 'wallet_login_nonce';

    /**
     * Wallets with their own login code, so preparing one login never cancels another.
     */
    public const LOGIN_WALLETS = ['metamask', 'tokenpocket', 'safepal'];

    public const VERIFIED_WALLET_SESSION_KEY = 'verified_wallet';

    /**
     * How long a sign-in message stays valid (in minutes).
     */
    public const CHALLENGE_MINUTES = 10;

    /**
     * Create a single-use sign-in message for the wallet and remember it in the session.
     */
    public static function issueChallenge(Request $request, string $address): string
    {
        $address = strtolower(trim($address));
        $message = implode("\n", [
            config('detailsApp.name', 'SYNC TRADE').' wallet login',
            '',
            'Sign this message to prove you own this wallet. It costs no gas and sends no transaction.',
            '',
            'Website: '.$request->getHost(),
            'Wallet: '.$address,
            'Code: '.Str::random(32),
        ]);

        $request->session()->put(self::CHALLENGE_SESSION_KEY, [
            'address' => $address,
            'message' => $message,
            'expires_at' => now()->addMinutes(self::CHALLENGE_MINUTES)->getTimestamp(),
        ]);

        return $message;
    }

    /**
     * Check the signature against the pending message. The message is discarded whatever the result.
     */
    public static function verifyChallenge(Request $request, string $address, string $signature): bool
    {
        $challenge = $request->session()->pull(self::CHALLENGE_SESSION_KEY);
        if (! is_array($challenge) || now()->getTimestamp() > $challenge['expires_at']) {
            return false;
        }

        $address = strtolower(trim($address));
        if (! hash_equals($challenge['address'], $address)) {
            return false;
        }

        $signer = self::recoverAddress($challenge['message'], $signature);

        return $signer !== null && hash_equals($address, $signer);
    }

    /**
     * Create a single-use code for a combined connect-and-sign request, where the wallet is not known yet.
     */
    public static function issueLoginNonce(Request $request, ?string $wallet = null): string
    {
        $nonce = Str::random(32);
        $request->session()->put(self::loginNonceKey($wallet), [
            'nonce' => $nonce,
            'expires_at' => now()->addMinutes(self::CHALLENGE_MINUTES)->getTimestamp(),
        ]);

        return $nonce;
    }

    /**
     * Check a Sign-In with Ethereum (EIP-4361) message: it must be for this website, this wallet and the pending code.
     */
    public static function verifyLoginMessage(Request $request, string $address, string $message, string $signature, ?string $wallet = null): bool
    {
        $pending = $request->session()->pull(self::loginNonceKey($wallet));
        if (! is_array($pending) || now()->getTimestamp() > $pending['expires_at']) {
            return false;
        }

        $address = strtolower(trim($address));
        $lines = explode("\n", $message);
        $nonces = array_values(preg_grep('/^Nonce: /', $lines));

        if ($lines[0] !== $request->getHttpHost().' wants you to sign in with your Ethereum account:'
            || strtolower($lines[1] ?? '') !== $address
            || count($nonces) !== 1
            || ! hash_equals('Nonce: '.$pending['nonce'], $nonces[0])) {
            return false;
        }

        $signer = self::recoverAddress($message, $signature);

        return $signer !== null && hash_equals($address, $signer);
    }

    private static function loginNonceKey(?string $wallet): string
    {
        return $wallet === null ? self::LOGIN_NONCE_SESSION_KEY : self::LOGIN_NONCE_SESSION_KEY.'_'.$wallet;
    }

    /**
     * Recover the lowercase address that produced a personal_sign (EIP-191) signature.
     */
    public static function recoverAddress(string $message, string $signature): ?string
    {
        if (! preg_match('/^0x[a-fA-F0-9]{130}$/', $signature)) {
            return null;
        }

        $recoveryId = hexdec(substr($signature, 130, 2));
        if ($recoveryId >= 27) {
            $recoveryId -= 27;
        }
        if ($recoveryId > 1) {
            return null;
        }

        $curve = new EC('secp256k1');
        $hash = Keccak::hash("\x19Ethereum Signed Message:\n".strlen($message).$message, 256);

        try {
            $publicKey = $curve->recoverPubKey($hash, [
                'r' => substr($signature, 2, 64),
                's' => substr($signature, 66, 64),
            ], $recoveryId);

            return '0x'.substr(Keccak::hash(substr(hex2bin($publicKey->encode('hex')), 1), 256), 24);
        } catch (\Throwable) {
            return null;
        }
    }
}
