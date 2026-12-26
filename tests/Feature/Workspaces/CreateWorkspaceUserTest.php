<?php

declare(strict_types=1);

namespace Tests\Feature\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateWorkspaceUserTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    #[Test]
    public function workspace_owner_can_create_a_member_with_temporary_password(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();

        $payload = [
            'name' => 'Ada Member',
            'email' => 'ada@example.com',
            'password' => 'temp-pass-123',
            'role' => Workspace::ROLE_MEMBER,
        ];

        $this->actingAs($owner);
        $response = $this->post(route('users.store'), $payload);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        /** @var User $created */
        $created = User::query()->where('email', $payload['email'])->first();

        self::assertNotNull($created);
        self::assertSame('Ada Member', $created->name);
        self::assertTrue(Hash::check('temp-pass-123', $created->password));
        self::assertNotNull($created->email_verified_at);
        self::assertTrue($created->onWorkspace($workspace));
        self::assertSame(Workspace::ROLE_MEMBER, $created->workspaces()->where('workspaces.id', $workspace->id)->first()->pivot->role);
        self::assertSame($workspace->id, $created->current_workspace_id);
    }

    #[Test]
    public function workspace_owner_can_create_a_user_with_owner_role_label(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();

        $this->actingAs($owner);
        $this->post(route('users.store'), [
            'name' => 'Co Owner',
            'email' => 'coowner@example.com',
            'password' => 'temp-pass-123',
            'role' => Workspace::ROLE_OWNER,
        ])->assertRedirect(route('users.index'));

        $created = User::query()->where('email', 'coowner@example.com')->first();

        self::assertNotNull($created);
        self::assertSame(
            Workspace::ROLE_OWNER,
            $created->workspaces()->where('workspaces.id', $workspace->id)->first()->pivot->role
        );
        // Primary ownership stays with the creating owner.
        self::assertSame($owner->id, $workspace->fresh()->owner_id);
    }

    #[Test]
    public function create_user_form_is_visible_to_owners(): void
    {
        $owner = $this->createUserWithWorkspace();

        $this->actingAs($owner);
        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee(__('Create User'))
            ->assertSee(__('Temporary password'))
            ->assertSee(__('Invite User'));
    }

    #[Test]
    public function non_owners_cannot_create_users(): void
    {
        $member = User::factory()
            ->hasAttached(
                Workspace::factory()->count(1),
                ['role' => Workspace::ROLE_MEMBER]
            )
            ->create();

        $this->actingAs($member);
        $response = $this->post(route('users.store'), [
            'name' => 'Nope',
            'email' => 'nope@example.com',
            'password' => 'temp-pass-123',
            'role' => Workspace::ROLE_MEMBER,
        ]);

        $response->assertStatus(404);
        $this->assertDatabaseMissing('users', ['email' => 'nope@example.com']);
    }

    #[Test]
    public function create_user_rejects_duplicate_email(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($owner);
        $response = $this->from(route('users.index'))->post(route('users.store'), [
            'name' => 'Taken',
            'email' => 'taken@example.com',
            'password' => 'temp-pass-123',
            'role' => Workspace::ROLE_MEMBER,
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHasErrors('email');
    }

    #[Test]
    public function created_user_can_log_in_with_temporary_password(): void
    {
        [$workspace, $owner] = $this->createUserAndWorkspace();

        $this->actingAs($owner);
        $this->post(route('users.store'), [
            'name' => 'Login Ready',
            'email' => 'loginready@example.com',
            'password' => 'temp-pass-123',
            'role' => Workspace::ROLE_MEMBER,
        ])->assertRedirect(route('users.index'));

        auth()->logout();

        $this->post('/login', [
            'email' => 'loginready@example.com',
            'password' => 'temp-pass-123',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }
}
