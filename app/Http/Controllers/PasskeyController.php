<?php

namespace App\Http\Controllers;

use App\Models\Passkey;
use App\Models\User;
use App\Services\WebAuthnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class PasskeyController extends Controller
{
    public function __construct(public WebAuthnService $webAuthn) {}

    /**
     * Generate WebAuthn creation options for registering a new biometric device.
     */
    public function registrationOptions(Request $request): JsonResponse
    {
        $rpId = $request->getHost();
        $result = $this->webAuthn->creationOptions($request->user(), $rpId);

        $request->session()->put('webauthn_register_challenge', $result['challenge']);

        return response()->json($result['options']);
    }

    /**
     * Verify attestation and store a new biometric passkey for the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'clientDataJSON' => ['required', 'string'],
            'attestationObject' => ['required', 'string'],
            'transports' => ['nullable', 'array'],
            'transports.*' => ['string', 'max:40'],
        ]);

        $challenge = $request->session()->pull('webauthn_register_challenge');
        if (! is_string($challenge) || $challenge === '') {
            return response()->json(['message' => 'Sessão de biometria expirada. Tente novamente.'], 422);
        }

        try {
            $verified = $this->webAuthn->verifyAttestation(
                $validated,
                $challenge,
                $request->getSchemeAndHttpHost(),
                $request->getHost()
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if (Passkey::where('credential_id', $verified['credential_id'])->exists()) {
            return response()->json(['message' => 'Esta biometria já está cadastrada.'], 422);
        }

        $passkey = $request->user()->passkeys()->create([
            'name' => trim((string) ($validated['name'] ?? '')) ?: 'Dispositivo biométrico',
            'credential_id' => $verified['credential_id'],
            'public_key_pem' => $verified['public_key_pem'],
            'algorithm' => $verified['algorithm'],
            'sign_count' => $verified['sign_count'],
            'transports' => $validated['transports'] ?? ['internal'],
            'last_used_at' => now(),
        ]);

        return response()->json([
            'message' => 'Biometria ativada com sucesso neste dispositivo.',
            'passkey' => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'created_at' => $passkey->created_at?->format('d/m/Y H:i'),
            ],
        ], 201);
    }

    /**
     * Remove a registered biometric passkey belonging to the authenticated user.
     */
    public function destroy(Request $request, Passkey $passkey): RedirectResponse
    {
        if ($passkey->user_id !== $request->user()->id) {
            abort(403);
        }

        $passkey->delete();

        return redirect()->route('profile.edit')->with('success', 'Dispositivo biométrico removido.');
    }

    /**
     * Generate WebAuthn assertion options for biometric login.
     */
    public function authenticationOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['nullable', 'email'],
        ]);

        $user = null;
        if (! empty($validated['email'])) {
            $user = User::where('email', $validated['email'])->first();
        }

        $result = $this->webAuthn->authenticationOptions($request->getHost(), $user);

        $request->session()->put('webauthn_login_challenge', $result['challenge']);

        return response()->json($result['options']);
    }

    /**
     * Verify a WebAuthn biometric assertion and sign the user into their workspace.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string'],
            'clientDataJSON' => ['required', 'string'],
            'authenticatorData' => ['required', 'string'],
            'signature' => ['required', 'string'],
        ]);

        $challenge = $request->session()->pull('webauthn_login_challenge');
        if (! is_string($challenge) || $challenge === '') {
            return response()->json(['message' => 'Desafio expirado. Toque novamente para autenticar.'], 422);
        }

        $passkey = Passkey::with('user')->where('credential_id', $validated['id'])->first();
        if (! $passkey || ! $passkey->user) {
            return response()->json(['message' => 'Nenhuma conta vinculada a esta biometria neste dispositivo.'], 422);
        }

        try {
            $newCount = $this->webAuthn->verifyAssertion(
                $validated,
                $passkey,
                $challenge,
                $request->getSchemeAndHttpHost(),
                $request->getHost()
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $passkey->update([
            'sign_count' => $newCount,
            'last_used_at' => now(),
        ]);

        Auth::login($passkey->user, true);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Login biométrico confirmado.',
            'redirect' => route('dashboard'),
        ]);
    }
}
