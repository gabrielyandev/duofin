<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use OpenSSLAsymmetricKey;
use RuntimeException;

class WebPushService
{
    /**
     * Cached VAPID keypair for the current request lifecycle.
     *
     * @var array{public_key: string, private_key: string, private_pem: string}|null
     */
    private ?array $cachedVapidKeys = null;

    /**
     * Return the base64url-encoded VAPID public key for browser PushManager.subscribe().
     */
    public function getPublicKey(): string
    {
        return $this->resolveVapidKeys()['public_key'];
    }

    /**
     * Generate a brand new P-256 VAPID keypair.
     *
     * @return array{public_key: string, private_key: string, private_pem: string}
     */
    public function generateVapidKeys(): array
    {
        $key = $this->createEcKey();
        $details = openssl_pkey_get_details($key);

        if (! is_array($details) || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
            throw new RuntimeException('Falha ao extrair chaves EC P-256 para Web Push.');
        }

        $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $d = str_pad($details['ec']['d'], 32, "\x00", STR_PAD_LEFT);

        $publicRaw = "\x04".$x.$y;
        $pem = '';
        if (! openssl_pkey_export($key, $pem, null, $this->openSslOptions())) {
            $pem = $this->buildEcPrivatePem($d, $publicRaw);
        }

        return [
            'public_key' => WebAuthnService::base64UrlEncode($publicRaw),
            'private_key' => WebAuthnService::base64UrlEncode($d),
            'private_pem' => $pem,
        ];
    }

    /**
     * Encrypt and send a Web Push notification payload (RFC 8291 aes128gcm + RFC 8292 VAPID).
     *
     * @param  array<string, mixed>  $payload
     */
    public function send(PushSubscription $subscription, array $payload): bool
    {
        $keys = $this->resolveVapidKeys();
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (! is_string($json)) {
            return false;
        }

        try {
            $encryptedBody = $this->encryptPayload(
                $json,
                $subscription->public_key,
                $subscription->auth_token
            );

            $jwt = $this->buildVapidJwt(
                $subscription->endpoint,
                (string) config('webpush.vapid.subject', 'mailto:contato@gabrielyandev.com.br'),
                $keys['private_pem']
            );

            $response = Http::timeout(8)
                ->withHeaders([
                    'Authorization' => sprintf('vapid t=%s, k=%s', $jwt, $keys['public_key']),
                    'Content-Encoding' => 'aes128gcm',
                    'TTL' => '86400',
                    'Urgency' => 'high',
                ])
                ->withBody($encryptedBody, 'application/octet-stream')
                ->post($subscription->endpoint);

            if (in_array($response->status(), [404, 410], true)) {
                $subscription->delete();

                return false;
            }

            if (! $response->successful()) {
                Log::warning('Web Push rejected by push service', [
                    'subscription_id' => $subscription->id,
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Web Push delivery failed', [
                'subscription_id' => $subscription->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Encrypt payload bytes using RFC 8291 aes128gcm content encoding.
     */
    public function encryptPayload(string $plaintext, string $userPublicKeyB64, string $userAuthB64): string
    {
        $uaPublic = WebAuthnService::base64UrlDecode($userPublicKeyB64);
        $authSecret = WebAuthnService::base64UrlDecode($userAuthB64);

        if (strlen($uaPublic) !== 65 || $uaPublic[0] !== "\x04" || strlen($authSecret) !== 16) {
            throw new RuntimeException('Chaves da assinatura Web Push inválidas.');
        }

        // Ephemeral application server P-256 keypair
        $asKey = $this->createEcKey();
        $asDetails = openssl_pkey_get_details($asKey);
        $asX = str_pad($asDetails['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $asY = str_pad($asDetails['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $asPublic = "\x04".$asX.$asY;

        // Compute ECDH P-256 shared secret
        $uaPem = $this->buildEcPublicPem($uaPublic);
        $ecdhSecret = openssl_pkey_derive($uaPem, $asKey, 32);
        if (! is_string($ecdhSecret)) {
            throw new RuntimeException('Falha na derivação ECDH para Web Push.');
        }
        $ecdhSecret = str_pad($ecdhSecret, 32, "\x00", STR_PAD_LEFT);

        // RFC 8291 Section 3.3 key schedule
        $keyInfo = "WebPush: info\x00".$uaPublic.$asPublic;
        $ikm = hash_hkdf('sha256', $ecdhSecret, 32, $keyInfo, $authSecret);

        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext."\x02",
            'aes-128-gcm',
            $cek,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            16
        );

        if (! is_string($ciphertext) || strlen($tag) !== 16) {
            throw new RuntimeException('Falha ao criptografar carga Web Push.');
        }

        // RFC 8188 aes128gcm header: salt(16) || rs(4) || idlen(1) || keyid(65)
        $header = $salt.pack('N', 4096).chr(strlen($asPublic)).$asPublic;

        return $header.$ciphertext.$tag;
    }

    /**
     * Build a signed RFC 8292 VAPID ES256 JWT token for the target push endpoint origin.
     */
    public function buildVapidJwt(string $endpoint, string $subject, string $privatePem): string
    {
        $parts = parse_url($endpoint);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('Endpoint de push inválido.');
        }

        $audience = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        $header = WebAuthnService::base64UrlEncode((string) json_encode([
            'typ' => 'JWT',
            'alg' => 'ES256',
        ]));

        $claims = WebAuthnService::base64UrlEncode((string) json_encode([
            'aud' => $audience,
            'exp' => time() + 43200,
            'sub' => $subject,
        ], JSON_UNESCAPED_SLASHES));

        $signingInput = $header.'.'.$claims;
        $derSignature = '';

        if (! openssl_sign($signingInput, $derSignature, $privatePem, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Falha ao assinar token VAPID.');
        }

        $rawSignature = $this->derSignatureToJose($derSignature);

        return $signingInput.'.'.WebAuthnService::base64UrlEncode($rawSignature);
    }

    /**
     * Resolve VAPID keys from config/.env or auto-generated private storage file.
     *
     * @return array{public_key: string, private_key: string, private_pem: string}
     */
    private function resolveVapidKeys(): array
    {
        if ($this->cachedVapidKeys !== null) {
            return $this->cachedVapidKeys;
        }

        $envPublic = config('webpush.vapid.public_key');
        $envPrivate = config('webpush.vapid.private_key');

        if (is_string($envPublic) && $envPublic !== '' && is_string($envPrivate) && $envPrivate !== '') {
            $publicRaw = WebAuthnService::base64UrlDecode($envPublic);
            $privateRaw = WebAuthnService::base64UrlDecode($envPrivate);

            return $this->cachedVapidKeys = [
                'public_key' => $envPublic,
                'private_key' => $envPrivate,
                'private_pem' => $this->buildEcPrivatePem($privateRaw, $publicRaw),
            ];
        }

        $storagePath = (string) config('webpush.vapid.storage_path', storage_path('app/private/vapid.json'));

        if (is_file($storagePath)) {
            $decoded = json_decode((string) file_get_contents($storagePath), true);
            if (is_array($decoded) && ! empty($decoded['public_key']) && ! empty($decoded['private_pem'])) {
                return $this->cachedVapidKeys = [
                    'public_key' => (string) $decoded['public_key'],
                    'private_key' => (string) ($decoded['private_key'] ?? ''),
                    'private_pem' => (string) $decoded['private_pem'],
                ];
            }
        }

        $generated = $this->generateVapidKeys();

        $dir = dirname($storagePath);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($storagePath, json_encode($generated, JSON_PRETTY_PRINT), LOCK_EX);
        @chmod($storagePath, 0600);

        return $this->cachedVapidKeys = $generated;
    }

    /**
     * Create a new OpenSSL P-256 EC keypair with Windows/Linux config fallback.
     */
    private function createEcKey(): OpenSSLAsymmetricKey
    {
        $options = array_merge([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ], $this->openSslOptions());

        $key = openssl_pkey_new($options);
        if (! $key instanceof OpenSSLAsymmetricKey) {
            throw new RuntimeException('Não foi possível inicializar chave EC P-256 via OpenSSL.');
        }

        return $key;
    }

    /**
     * Provide OpenSSL config path on Windows installations where OPENSSL_CONF is unset.
     *
     * @return array<string, string>
     */
    private function openSslOptions(): array
    {
        $candidates = array_filter([
            getenv('OPENSSL_CONF') ?: null,
            php_ini_loaded_file() ? dirname((string) php_ini_loaded_file()).'/extras/ssl/openssl.cnf' : null,
            dirname(PHP_BINARY).'/extras/ssl/openssl.cnf',
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return ['config' => $path];
            }
        }

        return [];
    }

    /**
     * Build standard SPKI PEM for a raw 65-byte uncompressed P-256 public key.
     */
    private function buildEcPublicPem(string $uncompressedPublicKey): string
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$uncompressedPublicKey;

        return "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($der), 64, "\n")
            ."-----END PUBLIC KEY-----\n";
    }

    /**
     * Build SEC1 EC PRIVATE KEY PEM from raw 32-byte private key d and 65-byte public key.
     */
    private function buildEcPrivatePem(string $privateRaw, string $publicRaw): string
    {
        $privateRaw = str_pad($privateRaw, 32, "\x00", STR_PAD_LEFT);
        $der = hex2bin('30770201010420')
            .$privateRaw
            .hex2bin('a00a06082a8648ce3d030107a144034200')
            .$publicRaw;

        return "-----BEGIN EC PRIVATE KEY-----\n"
            .chunk_split(base64_encode($der), 64, "\n")
            ."-----END EC PRIVATE KEY-----\n";
    }

    /**
     * Convert ASN.1 DER ECDSA signature from OpenSSL into 64-byte raw (R || S) JWS format.
     */
    private function derSignatureToJose(string $der): string
    {
        $offset = 0;
        if (ord($der[$offset++]) !== 0x30) {
            throw new RuntimeException('Assinatura DER inválida.');
        }

        $seqLen = ord($der[$offset++]);
        if (($seqLen & 0x80) !== 0) {
            $offset += ($seqLen & 0x7F);
        }

        if (ord($der[$offset++]) !== 0x02) {
            throw new RuntimeException('Componente R da assinatura DER inválido.');
        }
        $rLen = ord($der[$offset++]);
        $r = ltrim(substr($der, $offset, $rLen), "\x00");
        $offset += $rLen;

        if (ord($der[$offset++]) !== 0x02) {
            throw new RuntimeException('Componente S da assinatura DER inválido.');
        }
        $sLen = ord($der[$offset++]);
        $s = ltrim(substr($der, $offset, $sLen), "\x00");

        return str_pad($r, 32, "\x00", STR_PAD_LEFT).str_pad($s, 32, "\x00", STR_PAD_LEFT);
    }
}
