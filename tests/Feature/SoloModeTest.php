<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoloModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_in_solo_mode_and_see_individual_dashboard(): void
    {
        $response = $this->post('/register', [
            'name' => 'Ana Souza',
            'email' => 'ana.solo@duofin.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'workspace_mode' => 'solo',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'ana.solo@duofin.test')->firstOrFail();
        $workspace = $user->currentWorkspace;

        $this->assertNotNull($workspace);
        $this->assertTrue($workspace->isSolo());
        $this->assertSame(1, $workspace->maxMembers());

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Compromissos fixos')
            ->assertDontSee('Equilíbrio do casal');

        $this->actingAs($user)
            ->get(route('workspaces.settings'))
            ->assertOk()
            ->assertSee('Modo individual')
            ->assertDontSee('Invalidar e gerar novo código');
    }

    public function test_another_user_cannot_join_a_solo_workspace(): void
    {
        $soloWorkspace = Workspace::create([
            'name' => 'Finanças Solo',
            'invite_code' => 'SOLO0001',
            'mode' => 'solo',
        ]);
        $owner = User::factory()->create(['current_workspace_id' => $soloWorkspace->id]);
        $soloWorkspace->users()->attach($owner->id, ['role' => 'owner']);

        $intruder = User::factory()->create();

        $this->actingAs($intruder)
            ->from(route('dashboard'))
            ->post(route('workspaces.join'), [
                'invite_code' => 'SOLO0001',
            ])
            ->assertSessionHasErrors('invite_code');

        $this->assertSame(1, $soloWorkspace->users()->count());
    }

    public function test_workspace_mode_switch_blocks_solo_when_two_members_exist(): void
    {
        $workspace = Workspace::create([
            'name' => 'Nosso Espaço',
            'invite_code' => 'COUPLE01',
            'mode' => 'couple',
        ]);

        $owner = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $workspace->users()->attach($owner->id, ['role' => 'owner']);

        // With 1 member, switching to solo succeeds
        $this->actingAs($owner)
            ->put(route('workspaces.update'), [
                'name' => 'Meu Espaço',
                'mode' => 'solo',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($workspace->fresh()->isSolo());

        // Switch back to couple and attach a second member
        $workspace->refresh();
        $workspace->update(['mode' => 'couple']);
        $partner = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $workspace->users()->attach($partner->id, ['role' => 'partner']);

        // With 2 members, switching to solo must be rejected
        $this->actingAs($owner)
            ->from(route('workspaces.settings'))
            ->put(route('workspaces.update'), [
                'name' => 'Nosso Espaço',
                'mode' => 'solo',
            ])
            ->assertSessionHasErrors('mode');

        $this->assertTrue($workspace->fresh()->isCouple());
    }
}
