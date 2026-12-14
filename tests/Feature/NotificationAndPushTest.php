<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\PushSubscription;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WebAuthnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotificationAndPushTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_and_paying_transaction_notifies_workspace_partner(): void
    {
        Http::fake();

        $workspace = Workspace::create([
            'name' => 'Casal Push',
            'invite_code' => 'PUSH0001',
        ]);

        $gabriel = User::factory()->create(['name' => 'Gabriel Silva', 'current_workspace_id' => $workspace->id]);
        $maria = User::factory()->create(['name' => 'Maria Costa', 'current_workspace_id' => $workspace->id]);
        $workspace->users()->attach($gabriel->id, ['role' => 'owner']);
        $workspace->users()->attach($maria->id, ['role' => 'partner']);

        $category = Category::create([
            'workspace_id' => $workspace->id,
            'name' => 'Mercado',
            'type' => 'expense',
            'color' => '#2563EB',
            'icon' => 'shopping-cart',
        ]);

        $account = Account::create([
            'workspace_id' => $workspace->id,
            'name' => 'Conta Principal',
            'type' => 'checking',
            'initial_balance' => 1000,
        ]);

        // Gabriel creates a pending expense -> Maria should receive a notification, Gabriel should not
        $this->actingAs($gabriel)->post(route('transactions.store'), [
            'description' => 'Compras do mês',
            'amount' => '245.50',
            'due_date' => now()->toDateString(),
            'category_id' => $category->id,
            'account_id' => $account->id,
            'type' => 'expense',
            'payment_method' => 'pix',
            'status' => 'pending',
            'is_installment' => '0',
        ])->assertRedirect();

        $this->assertSame(0, $gabriel->appNotifications()->count());
        $this->assertSame(1, $maria->appNotifications()->count());
        $this->assertStringContainsString('Compras do mês', $maria->appNotifications()->first()->body);

        // Gabriel marks it paid -> Maria gets paid notification
        $tx = Transaction::withoutGlobalScopes()->firstOrFail();
        $this->actingAs($gabriel)
            ->patch(route('transactions.update-status', $tx))
            ->assertRedirect();

        $this->assertSame(2, $maria->appNotifications()->count());

        // Maria lists notifications and marks all read
        $listResponse = $this->actingAs($maria)->getJson(route('notifications.index'));
        $listResponse->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonCount(2, 'notifications');

        $firstId = $maria->appNotifications()->first()->id;
        $this->actingAs($gabriel)->postJson(route('notifications.read', $firstId))->assertForbidden();

        $this->actingAs($maria)->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_push_subscription_lifecycle_and_encrypted_delivery(): void
    {
        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response('', 201),
        ]);

        $user = User::factory()->create();
        [$publicKeyB64, $authB64] = $this->generateSubscriberKeys();
        $endpoint = 'https://fcm.googleapis.com/fcm/send/test-subscription-token';

        $this->actingAs($user)->postJson(route('push.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => $publicKeyB64,
                'auth' => $authB64,
            ],
            'content_encoding' => 'aes128gcm',
        ])->assertOk();

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);

        // Send test notification and confirm RFC 8291/8292 encrypted push request was dispatched
        $this->actingAs($user)->postJson(route('push.test'))->assertOk();

        Http::assertSent(function ($request) use ($endpoint): bool {
            return $request->url() === $endpoint
                && str_starts_with((string) $request->header('Authorization')[0], 'vapid t=')
                && ($request->header('Content-Encoding')[0] ?? '') === 'aes128gcm'
                && strlen($request->body()) > 86;
        });

        // Unsubscribe cleanly
        $this->actingAs($user)->postJson(route('push.unsubscribe'), [
            'endpoint' => $endpoint,
        ])->assertOk();

        $this->assertSame(0, PushSubscription::where('user_id', $user->id)->count());
    }

    public function test_due_reminders_command_notifies_once_per_day(): void
    {
        Http::fake();

        $workspace = Workspace::create([
            'name' => 'Casal Lembrete',
            'invite_code' => 'DUE00001',
        ]);
        $user = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $workspace->users()->attach($user->id, ['role' => 'owner']);

        $category = Category::create([
            'workspace_id' => $workspace->id,
            'name' => 'Moradia',
            'type' => 'expense',
            'color' => '#2563EB',
            'icon' => 'home',
        ]);

        $account = Account::create([
            'workspace_id' => $workspace->id,
            'name' => 'Banco',
            'type' => 'checking',
            'initial_balance' => 500,
        ]);

        Transaction::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'description' => 'Internet Fibra',
            'amount' => 119.90,
            'due_date' => now()->addDay()->toDateString(),
            'type' => 'expense',
            'payment_method' => 'pix',
            'status' => 'pending',
        ]);

        $this->artisan('duofin:send-due-reminders')->assertSuccessful();
        $this->assertSame(1, AppNotification::where('user_id', $user->id)->count());

        // Second execution same day must deduplicate
        $this->artisan('duofin:send-due-reminders')->assertSuccessful();
        $this->assertSame(1, AppNotification::where('user_id', $user->id)->count());
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function generateSubscriberKeys(): array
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
        $details = openssl_pkey_get_details($key);
        $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        return [
            WebAuthnService::base64UrlEncode("\x04".$x.$y),
            WebAuthnService::base64UrlEncode(random_bytes(16)),
        ];
    }
}
