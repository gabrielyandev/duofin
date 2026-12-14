<?php

namespace Tests\Feature;

use App\Models\Passkey;
use App\Models\User;
use App\Services\WebAuthnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSSLAsymmetricKey;
use Tests\TestCase;

class PasskeyAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_login_with_biometric_passkey(): void
    {
        $user = User::factory()->create();

        // 1. Request WebAuthn creation options
        $optionsResponse = $this->actingAs($user)
            ->postJson('/profile/passkeys/options');

        $optionsResponse->assertOk()
            ->assertJsonStructure(['challenge', 'rp' => ['id', 'name'], 'user' => ['id', 'name']]);

        $challenge = $optionsResponse->json('challenge');
        $rpId = $optionsResponse->json('rp.id');

        // 2. Generate a real P-256 authenticator keypair and WebAuthn attestationObject
        [$privateKey, $x, $y] = $this->generateEcKeypair();
        $credentialIdRaw = random_bytes(32);
        $credentialId = WebAuthnService::base64UrlEncode($credentialIdRaw);

        $coseKey = $this->encodeCborMap([
            1 => 2,      // kty: EC2
            3 => -7,     // alg: ES256
            -1 => 1,     // crv: P-256
            -2 => $x,    // x
            -3 => $y,    // y
        ]);

        $authData = hash('sha256', $rpId, true)
            .chr(0x45) // UP + UV + AT
            .pack('N', 1)
            .str_repeat("\x00", 16) // AAGUID
            .pack('n', strlen($credentialIdRaw))
            .$credentialIdRaw
            .$coseKey;

        $attestationObject = $this->encodeCborMap([
            'fmt' => 'none',
            'attStmt' => [],
            'authData' => $authData,
        ]);

        $origin = rtrim(url('/'), '/');

        $clientDataCreate = json_encode([
            'type' => 'webauthn.create',
            'challenge' => $challenge,
            'origin' => $origin,
        ]);

        // 3. Store passkey
        $storeResponse = $this->actingAs($user)->postJson('/profile/passkeys', [
            'name' => 'Android Pixel',
            'clientDataJSON' => WebAuthnService::base64UrlEncode((string) $clientDataCreate),
            'attestationObject' => WebAuthnService::base64UrlEncode($attestationObject),
            'transports' => ['internal'],
        ]);

        $storeResponse->assertCreated();
        $this->assertDatabaseHas('passkeys', [
            'user_id' => $user->id,
            'name' => 'Android Pixel',
            'credential_id' => $credentialId,
        ]);

        // 4. Logout and perform passwordless biometric login
        $this->post('/logout');
        $this->assertGuest();

        $loginOptResponse = $this->postJson('/auth/passkey/options');
        $loginOptResponse->assertOk();
        $loginChallenge = $loginOptResponse->json('challenge');

        $clientDataGet = (string) json_encode([
            'type' => 'webauthn.get',
            'challenge' => $loginChallenge,
            'origin' => $origin,
        ]);

        $assertionAuthData = hash('sha256', $rpId, true)
            .chr(0x05) // UP + UV
            .pack('N', 2);

        $signature = '';
        openssl_sign(
            $assertionAuthData.hash('sha256', $clientDataGet, true),
            $signature,
            $privateKey,
            OPENSSL_ALGO_SHA256
        );

        $verifyResponse = $this->postJson('/auth/passkey/verify', [
            'id' => $credentialId,
            'clientDataJSON' => WebAuthnService::base64UrlEncode($clientDataGet),
            'authenticatorData' => WebAuthnService::base64UrlEncode($assertionAuthData),
            'signature' => WebAuthnService::base64UrlEncode($signature),
        ]);

        $verifyResponse->assertOk()->assertJsonPath('redirect', route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(2, Passkey::where('credential_id', $credentialId)->first()->sign_count);
    }

    public function test_tampered_biometric_signature_is_rejected(): void
    {
        $user = User::factory()->create();
        [, $x, $y] = $this->generateEcKeypair();
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200')."\x04".$x.$y;
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";

        $credentialId = WebAuthnService::base64UrlEncode(random_bytes(16));
        $user->passkeys()->create([
            'name' => 'iPhone',
            'credential_id' => $credentialId,
            'public_key_pem' => $pem,
            'algorithm' => -7,
            'sign_count' => 1,
        ]);

        $optResponse = $this->postJson('/auth/passkey/options');
        $challenge = $optResponse->json('challenge');
        $rpId = $optResponse->json('rpId');

        $clientDataGet = (string) json_encode([
            'type' => 'webauthn.get',
            'challenge' => $challenge,
            'origin' => rtrim(url('/'), '/'),
        ]);

        $assertionAuthData = hash('sha256', $rpId, true).chr(0x05).pack('N', 2);

        $response = $this->postJson('/auth/passkey/verify', [
            'id' => $credentialId,
            'clientDataJSON' => WebAuthnService::base64UrlEncode($clientDataGet),
            'authenticatorData' => WebAuthnService::base64UrlEncode($assertionAuthData),
            'signature' => WebAuthnService::base64UrlEncode('invalid-signature-bytes'),
        ]);

        $response->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_user_can_delete_own_passkey_but_not_another_users_passkey(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $passkey = $owner->passkeys()->create([
            'name' => 'Meu Celular',
            'credential_id' => WebAuthnService::base64UrlEncode(random_bytes(16)),
            'public_key_pem' => 'dummy-pem',
            'algorithm' => -7,
            'sign_count' => 0,
        ]);

        $this->actingAs($other)
            ->delete(route('passkeys.destroy', $passkey))
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('passkeys.destroy', $passkey))
            ->assertRedirect(route('profile.edit'));

        $this->assertDatabaseMissing('passkeys', ['id' => $passkey->id]);
    }

    /**
     * @return array{0: OpenSSLAsymmetricKey, 1: string, 2: string}
     */
    private function generateEcKeypair(): array
    {
        $options = [
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ];

        $cnf = php_ini_loaded_file() ? dirname((string) php_ini_loaded_file()).'/extras/ssl/openssl.cnf' : '';
        if ($cnf !== '' && is_file($cnf)) {
            $options['config'] = $cnf;
        }

        $key = openssl_pkey_new($options);
        $this->assertInstanceOf(OpenSSLAsymmetricKey::class, $key);

        $details = openssl_pkey_get_details($key);
        $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        return [$key, $x, $y];
    }

    /**
     * Minimal CBOR encoder for test attestation & COSE key construction.
     *
     * @param  array<int|string, mixed>  $map
     */
    private function encodeCborMap(array $map): string
    {
        $out = $this->encodeCborHeader(5, count($map));
        foreach ($map as $key => $value) {
            $out .= is_int($key) ? $this->encodeCborInt($key) : $this->encodeCborText((string) $key);
            $out .= $this->encodeCborValue($value, $key);
        }

        return $out;
    }

    private function encodeCborValue(mixed $value, int|string $key): string
    {
        if (is_int($value)) {
            return $this->encodeCborInt($value);
        }
        if (is_array($value)) {
            return $this->encodeCborMap($value);
        }
        if (is_string($value)) {
            if ($key === 'fmt') {
                return $this->encodeCborText($value);
            }

            return $this->encodeCborHeader(2, strlen($value)).$value;
        }

        return "\xf6";
    }

    private function encodeCborInt(int $value): string
    {
        if ($value >= 0) {
            return $this->encodeCborHeader(0, $value);
        }

        return $this->encodeCborHeader(1, -1 - $value);
    }

    private function encodeCborText(string $text): string
    {
        return $this->encodeCborHeader(3, strlen($text)).$text;
    }

    private function encodeCborHeader(int $majorType, int $length): string
    {
        $prefix = $majorType << 5;
        if ($length < 24) {
            return chr($prefix | $length);
        }
        if ($length < 256) {
            return chr($prefix | 24).chr($length);
        }

        return chr($prefix | 25).pack('n', $length);
    }
}
