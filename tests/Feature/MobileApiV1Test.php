<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileApiV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_register_login_dashboard_transactions_and_recurring_flow(): void
    {
        // 1. Register in solo mode via /api/v1/auth/register
        $reg = $this->postJson('/api/v1/auth/register', [
            'name' => 'Gabriel Mobile',
            'email' => 'gabriel.mobile@duofin.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'workspace_mode' => 'solo',
            'device_name' => 'Pixel 8',
        ]);

        $reg->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email'], 'workspace' => ['id', 'mode', 'is_solo']])
            ->assertJsonPath('workspace.is_solo', true);

        $token = $reg->json('token');

        // 2. Fetch dashboard with Sanctum Bearer token and enforce mobile JSON contract
        $dash = $this->withToken($token)->getJson('/api/v1/dashboard');
        $dash->assertOk()
            ->assertJsonPath('workspace.is_solo', true)
            ->assertJsonCount(1, 'accounts')
            ->assertJsonCount(7, 'categories')
            ->assertJsonStructure([
                'year',
                'month',
                'workspace' => ['id', 'name', 'mode', 'is_solo', 'members'],
                'metrics' => [
                    'month_label',
                    'account_balance',
                    'formatted_account_balance',
                    'month_income_paid',
                    'formatted_month_income_paid',
                    'month_expenses',
                    'formatted_month_expenses',
                    'month_net_balance',
                    'formatted_month_net_balance',
                    'spending_by_category',
                    'spending_by_member' => [
                        ['id', 'user_id', 'name', 'initials', 'avatar_url', 'role', 'total', 'formatted_total', 'percentage'],
                    ],
                    'upcoming_bills',
                ],
                'recurring_summary' => [
                    'active_count',
                    'formatted_monthly_expenses',
                    'formatted_monthly_income',
                    'items',
                ],
                'accounts',
                'categories',
                'unread_notifications',
            ]);

        $this->assertIsArray($dash->json('metrics.spending_by_category'));
        $this->assertIsArray($dash->json('metrics.upcoming_bills'));

        $accountId = $dash->json('accounts.0.id');
        $categoryId = collect($dash->json('categories'))->firstWhere('type', 'expense')['id'];

        // 3. Create a recurring expense via /api/v1/transactions
        $create = $this->withToken($token)->postJson('/api/v1/transactions', [
            'description' => 'Spotify Duo',
            'amount' => 34.90,
            'due_date' => now()->toDateString(),
            'category_id' => $categoryId,
            'account_id' => $accountId,
            'type' => 'expense',
            'payment_method' => 'credit_card',
            'status' => 'pending',
            'is_recurring' => true,
            'frequency' => 'monthly',
            'idempotency_key' => 'mob-idem-001',
        ]);

        $create->assertCreated()
            ->assertJsonPath('recurring.description', 'Spotify Duo');

        // 3b. Re-fetch dashboard and verify spending_by_category & upcoming_bills populated
        $dashAfter = $this->withToken($token)->getJson('/api/v1/dashboard');
        $dashAfter->assertOk()
            ->assertJsonCount(1, 'metrics.spending_by_category')
            ->assertJsonStructure([
                'metrics' => [
                    'spending_by_category' => [
                        ['id', 'name', 'color', 'icon', 'total', 'percentage', 'formatted_total'],
                    ],
                ],
            ]);

        // 4. List transactions and toggle status to paid
        $list = $this->withToken($token)->getJson('/api/v1/transactions');
        $list->assertOk()->assertJsonPath('summary.count', 1);
        $txId = $list->json('data.0.id');

        $this->withToken($token)
            ->patchJson("/api/v1/transactions/{$txId}/status")
            ->assertOk()
            ->assertJsonPath('transaction.is_paid', true);

        // 5. Logout revokes token
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    }

    public function test_mobile_expo_push_token_registration_and_native_notification_delivery(): void
    {
        Http::fake([
            'https://exp.host/--/api/v2/push/send' => Http::response([
                'data' => [['status' => 'ok', 'id' => 'ticket-123']],
            ], 200),
        ]);

        $user = User::factory()->create();
        $token = $user->createToken('android-phone')->plainTextToken;

        $expoToken = 'ExponentPushToken[abc123XYZ-test-device]';

        $this->withToken($token)
            ->postJson('/api/v1/device-tokens', [
                'token' => $expoToken,
                'platform' => 'android',
                'device_name' => 'Galaxy S24',
            ])
            ->assertOk();

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $user->id,
            'token' => $expoToken,
            'platform' => 'android',
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/notifications/test')
            ->assertOk()
            ->assertJsonPath('devices_count', 1);

        Http::assertSent(function ($request) use ($expoToken): bool {
            return $request->url() === 'https://exp.host/--/api/v2/push/send'
                && ($request->data()[0]['to'] ?? null) === $expoToken;
        });

        $this->withToken($token)
            ->deleteJson('/api/v1/device-tokens', ['token' => $expoToken])
            ->assertOk();

        $this->assertSame(0, DeviceToken::where('user_id', $user->id)->count());
    }

    public function test_mobile_profile_avatar_upload_and_accounts_categories_crud(): void
    {
        Storage::fake('public');

        $reg = $this->postJson('/api/v1/auth/register', [
            'name' => 'Maria Mobile',
            'email' => 'maria.mobile@duofin.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'workspace_mode' => 'couple',
        ])->assertCreated();

        $token = $reg->json('token');

        // Upload avatar via multipart POST /api/v1/profile
        $avatarRes = $this->withToken($token)->post('/api/v1/profile', [
            'name' => 'Maria Updated',
            'email' => 'maria.mobile@duofin.test',
            'avatar' => UploadedFile::fake()->image('selfie.jpg', 200, 200),
        ], ['Accept' => 'application/json']);

        $avatarRes->assertOk()
            ->assertJsonPath('user.name', 'Maria Updated');
        $this->assertNotNull($avatarRes->json('user.avatar_url'));

        // Accounts CRUD
        $accRes = $this->withToken($token)->postJson('/api/v1/accounts', [
            'name' => 'Inter',
            'initial_balance' => 500,
            'color' => '#F97316',
        ])->assertCreated();

        $accId = $accRes->json('data.id');
        $this->withToken($token)->deleteJson("/api/v1/accounts/{$accId}")->assertOk();
        $this->assertDatabaseMissing('accounts', ['id' => $accId]);

        // Categories CRUD
        $catRes = $this->withToken($token)->postJson('/api/v1/categories', [
            'name' => 'Pets',
            'type' => 'expense',
            'color' => '#EC4899',
            'icon' => 'heart',
        ])->assertCreated();

        $catId = $catRes->json('data.id');
        $this->withToken($token)->deleteJson("/api/v1/categories/{$catId}")->assertOk();
        $this->assertDatabaseMissing('categories', ['id' => $catId]);

        // Workspace isolation check: create second user and verify zero leakage
        $other = $this->postJson('/api/v1/auth/register', [
            'name' => 'Outro Usuario',
            'email' => 'outro@duofin.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'workspace_mode' => 'solo',
        ])->assertCreated();

        $otherToken = $other->json('token');
        $mariaAccount = Account::withoutGlobalScopes()->where('workspace_id', $reg->json('workspace.id'))->firstOrFail();

        // Reset in-process Sanctum guard cache to simulate a separate client request
        app('auth')->forgetGuards();

        $this->withToken($otherToken)
            ->deleteJson("/api/v1/accounts/{$mariaAccount->id}")
            ->assertNotFound();
    }
}
