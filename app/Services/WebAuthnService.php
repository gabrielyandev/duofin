<?php

namespace App\Services;

use App\Models\Passkey;
use App\Models\User;
use RuntimeException;

class WebAuthnService
{
    /**
     * Encode binary bytes to base64url without padding.
     */
    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Decode base64url string to raw binary bytes.
     */
    public static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Formato Base64URL inválido.');
        }

        return $decoded;
    }

    /**
     * Build WebAuthn PublicKeyCredentialCreationOptions for a user.
     *
     * @return array{challenge: string, options: array<string, mixed>}
     */
    public function creationOptions(User $user, string $rpId): array
    {
        $challenge = self::base64UrlEncode(random_bytes(32));

        $excludeCredentials = $user->passkeys()
            ->get(['credential_id', 'transports'])
            ->map(fn (Passkey $key): array => array_filter([
                'type' => 'public-key',
                'id' => $key->credential_id,
                'transports' => $key->transports ?: null,
            ]))
            ->values()
            ->all();

        return [
            'challenge' => $challenge,
            'options' => [
                'challenge' => $challenge,
                'rp' => [
                    'name' => config('app.name', 'DuoFin'),
                    'id' => $rpId,
                ],
                'user' => [
                    'id' => self::base64UrlEncode((string) $user->id),
                    'name' => $user->email,
                    'displayName' => $user->name,
                ],
                'pubKeyCredParams' => [
                    ['type' => 'public-key', 'alg' => -7],   // ES256 (P-256)
                    ['type' => 'public-key', 'alg' => -257], // RS256 (RSA)
                ],
                'timeout' => 60000,
                'attestation' => 'none',
                'authenticatorSelection' => [
                    'authenticatorAttachment' => 'platform',
                    'residentKey' => 'preferred',
                    'requireResidentKey' => false,
                    'userVerification' => 'required',
                ],
                'excludeCredentials' => $excludeCredentials,
            ],
        ];
    }

    /**
     * Build WebAuthn PublicKeyCredentialRequestOptions for biometric sign-in.
     *
     * @return array{challenge: string, options: array<string, mixed>}
     */
    public function authenticationOptions(string $rpId, ?User $user = null): array
    {
        $challenge = self::base64UrlEncode(random_bytes(32));

        $allowCredentials = [];
        if ($user !== null) {
            $allowCredentials = $user->passkeys()
                ->get(['credential_id', 'transports'])
                ->map(fn (Passkey $key): array => array_filter([
                    'type' => 'public-key',
                    'id' => $key->credential_id,
                    'transports' => $key->transports ?: null,
                ]))
                ->values()
                ->all();
        }

        return [
            'challenge' => $challenge,
            'options' => [
                'challenge' => $challenge,
                'rpId' => $rpId,
                'timeout' => 60000,
                'userVerification' => 'required',
                'allowCredentials' => $allowCredentials,
            ],
        ];
    }

    /**
     * Verify a WebAuthn registration attestation and extract credential ID & PEM public key.
     *
     * @param  array<string, mixed>  $payload
     * @return array{credential_id: string, public_key_pem: string, algorithm: int, sign_count: int}
     */
    public function verifyAttestation(
        array $payload,
        string $expectedChallenge,
        string $expectedOrigin,
        string $rpId
    ): array {
        $clientDataRaw = self::base64UrlDecode((string) ($payload['clientDataJSON'] ?? ''));
        $clientData = json_decode($clientDataRaw, true);

        if (! is_array($clientData)) {
            throw new RuntimeException('Dados do autenticador inválidos.');
        }

        if (($clientData['type'] ?? null) !== 'webauthn.create') {
            throw new RuntimeException('Tipo de cerimônia WebAuthn inválido.');
        }

        if (! hash_equals($expectedChallenge, (string) ($clientData['challenge'] ?? ''))) {
            throw new RuntimeException('Desafio de segurança expirado ou inválido.');
        }

        $this->assertOriginMatches((string) ($clientData['origin'] ?? ''), $expectedOrigin);

        $attestationRaw = self::base64UrlDecode((string) ($payload['attestationObject'] ?? ''));
        $offset = 0;
        $attestation = $this->decodeCbor($attestationRaw, $offset);

        if (! is_array($attestation) || ! isset($attestation['authData']) || ! is_string($attestation['authData'])) {
            throw new RuntimeException('Objeto de atestação inválido.');
        }

        $authData = $attestation['authData'];
        if (strlen($authData) < 55) {
            throw new RuntimeException('AuthenticatorData incompleto.');
        }

        $rpIdHash = substr($authData, 0, 32);
        if (! hash_equals(hash('sha256', $rpId, true), $rpIdHash)) {
            throw new RuntimeException('Domínio (RP ID) da credencial não corresponde.');
        }

        $flags = ord($authData[32]);
        $userPresent = ($flags & 0x01) !== 0;
        $attestedDataIncluded = ($flags & 0x40) !== 0;

        if (! $userPresent || ! $attestedDataIncluded) {
            throw new RuntimeException('Presença do usuário ou chave pública ausente na atestação.');
        }

        $signCount = unpack('N', substr($authData, 33, 4))[1];

        // Bytes 37..52 = AAGUID (16 bytes), Bytes 53..54 = credentialId length
        $credIdLen = unpack('n', substr($authData, 53, 2))[1];
        if ($credIdLen <= 0 || strlen($authData) < 55 + $credIdLen) {
            throw new RuntimeException('Identificador da credencial inválido.');
        }

        $credentialIdRaw = substr($authData, 55, $credIdLen);
        $credentialId = self::base64UrlEncode($credentialIdRaw);

        $coseOffset = 55 + $credIdLen;
        $coseKey = $this->decodeCbor($authData, $coseOffset);

        if (! is_array($coseKey)) {
            throw new RuntimeException('Chave pública COSE inválida.');
        }

        [$pem, $algorithm] = $this->coseKeyToPem($coseKey);

        return [
            'credential_id' => $credentialId,
            'public_key_pem' => $pem,
            'algorithm' => $algorithm,
            'sign_count' => (int) $signCount,
        ];
    }

    /**
     * Verify a WebAuthn authentication assertion against a stored Passkey.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyAssertion(
        array $payload,
        Passkey $passkey,
        string $expectedChallenge,
        string $expectedOrigin,
        string $rpId
    ): int {
        $clientDataRaw = self::base64UrlDecode((string) ($payload['clientDataJSON'] ?? ''));
        $clientData = json_decode($clientDataRaw, true);

        if (! is_array($clientData)) {
            throw new RuntimeException('Dados da autenticação biométrica inválidos.');
        }

        if (($clientData['type'] ?? null) !== 'webauthn.get') {
            throw new RuntimeException('Tipo de autenticação inválido.');
        }

        if (! hash_equals($expectedChallenge, (string) ($clientData['challenge'] ?? ''))) {
            throw new RuntimeException('Desafio de segurança expirado. Tente novamente.');
        }

        $this->assertOriginMatches((string) ($clientData['origin'] ?? ''), $expectedOrigin);

        $authData = self::base64UrlDecode((string) ($payload['authenticatorData'] ?? ''));
        $signature = self::base64UrlDecode((string) ($payload['signature'] ?? ''));

        if (strlen($authData) < 37) {
            throw new RuntimeException('AuthenticatorData inválido.');
        }

        $rpIdHash = substr($authData, 0, 32);
        if (! hash_equals(hash('sha256', $rpId, true), $rpIdHash)) {
            throw new RuntimeException('Domínio da biometria não corresponde.');
        }

        $flags = ord($authData[32]);
        if (($flags & 0x01) === 0) {
            throw new RuntimeException('Presença do usuário não confirmada.');
        }

        $signedData = $authData.hash('sha256', $clientDataRaw, true);
        $verified = openssl_verify($signedData, $signature, $passkey->public_key_pem, OPENSSL_ALGO_SHA256);

        if ($verified !== 1) {
            throw new RuntimeException('Assinatura biométrica inválida.');
        }

        $newSignCount = (int) unpack('N', substr($authData, 33, 4))[1];
        if ($passkey->sign_count > 0 && $newSignCount > 0 && $newSignCount <= $passkey->sign_count) {
            throw new RuntimeException('Contador de segurança inconsistente. Credencial recusada.');
        }

        return max($newSignCount, $passkey->sign_count);
    }

    /**
     * Validate WebAuthn origin (allowing exact match or Android APK key hash origin inside TWA if configured).
     */
    private function assertOriginMatches(string $actualOrigin, string $expectedOrigin): void
    {
        if (hash_equals(rtrim($expectedOrigin, '/'), rtrim($actualOrigin, '/'))) {
            return;
        }

        // Allow https/http localhost port mismatch only in local dev
        $actualHost = parse_url($actualOrigin, PHP_URL_HOST);
        $expectedHost = parse_url($expectedOrigin, PHP_URL_HOST);
        if (app()->environment('local') && $actualHost === $expectedHost) {
            return;
        }

        throw new RuntimeException('Origem da requisição biométrica não autorizada.');
    }

    /**
     * Convert a decoded COSE public key map to standard PEM SPKI format.
     *
     * @param  array<int|string, mixed>  $coseKey
     * @return array{0: string, 1: int}
     */
    private function coseKeyToPem(array $coseKey): array
    {
        $kty = (int) ($coseKey[1] ?? 0);
        $alg = (int) ($coseKey[3] ?? -7);

        // EC2 (P-256 / ES256)
        if ($kty === 2) {
            $crv = (int) ($coseKey[-1] ?? 0);
            $x = $coseKey[-2] ?? null;
            $y = $coseKey[-3] ?? null;

            if ($crv !== 1 || ! is_string($x) || ! is_string($y) || strlen($x) !== 32 || strlen($y) !== 32) {
                throw new RuntimeException('Curva elíptica não suportada (esperado P-256).');
            }

            // Fixed ASN.1 DER SubjectPublicKeyInfo header for EC prime256v1 uncompressed point
            $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200')."\x04".$x.$y;

            return [$this->derToPem($der), $alg ?: -7];
        }

        // RSA (RS256)
        if ($kty === 3) {
            $n = $coseKey[-1] ?? null;
            $e = $coseKey[-2] ?? null;

            if (! is_string($n) || ! is_string($e)) {
                throw new RuntimeException('Chave pública RSA inválida.');
            }

            $modulus = $this->asn1Integer($n);
            $exponent = $this->asn1Integer($e);
            $rsaPublicKey = $this->asn1Sequence($modulus.$exponent);
            $bitString = "\x03".$this->asn1Length(strlen($rsaPublicKey) + 1)."\x00".$rsaPublicKey;
            $algoId = hex2bin('300d06092a864886f70d0101010500');
            $der = $this->asn1Sequence($algoId.$bitString);

            return [$this->derToPem($der), $alg ?: -257];
        }

        throw new RuntimeException('Algoritmo de chave biométrica não suportado.');
    }

    private function derToPem(string $der): string
    {
        return "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($der), 64, "\n")
            ."-----END PUBLIC KEY-----\n";
    }

    private function asn1Length(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($bytes)).$bytes;
    }

    private function asn1Sequence(string $content): string
    {
        return "\x30".$this->asn1Length(strlen($content)).$content;
    }

    private function asn1Integer(string $bytes): string
    {
        $bytes = ltrim($bytes, "\x00");
        if ($bytes === '' || (ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\x00".$bytes;
        }

        return "\x02".$this->asn1Length(strlen($bytes)).$bytes;
    }

    /**
     * Minimal RFC 8949 CBOR decoder supporting WebAuthn attestationObject & COSE keys.
     */
    private function decodeCbor(string $data, int &$offset): mixed
    {
        if ($offset >= strlen($data)) {
            throw new RuntimeException('CBOR truncado.');
        }

        $initial = ord($data[$offset++]);
        $majorType = $initial >> 5;
        $additional = $initial & 0x1F;

        $readLength = function (int $add) use ($data, &$offset): int {
            if ($add < 24) {
                return $add;
            }
            if ($add === 24) {
                return ord($data[$offset++]);
            }
            if ($add === 25) {
                $val = unpack('n', substr($data, $offset, 2))[1];
                $offset += 2;

                return $val;
            }
            if ($add === 26) {
                $val = unpack('N', substr($data, $offset, 4))[1];
                $offset += 4;

                return $val;
            }
            if ($add === 27) {
                $val = unpack('J', substr($data, $offset, 8))[1];
                $offset += 8;

                return $val;
            }

            throw new RuntimeException('Formato CBOR não suportado.');
        };

        return match ($majorType) {
            0 => $readLength($additional),
            1 => -1 - $readLength($additional),
            2, 3 => (function () use ($data, &$offset, $additional, $readLength): string {
                $len = $readLength($additional);
                $chunk = substr($data, $offset, $len);
                $offset += $len;

                return $chunk;
            })(),
            4 => (function () use ($data, &$offset, $additional, $readLength): array {
                $count = $readLength($additional);
                $items = [];
                for ($i = 0; $i < $count; $i++) {
                    $items[] = $this->decodeCbor($data, $offset);
                }

                return $items;
            })(),
            5 => (function () use ($data, &$offset, $additional, $readLength): array {
                $count = $readLength($additional);
                $map = [];
                for ($i = 0; $i < $count; $i++) {
                    $key = $this->decodeCbor($data, $offset);
                    $map[$key] = $this->decodeCbor($data, $offset);
                }

                return $map;
            })(),
            6 => (function () use ($data, &$offset, $additional, $readLength): mixed {
                $readLength($additional);

                return $this->decodeCbor($data, $offset);
            })(),
            7 => match ($additional) {
                20 => false,
                21 => true,
                22, 23 => null,
                default => null,
            },
            default => throw new RuntimeException('Tipo CBOR desconhecido.'),
        };
    }
}
