<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class InviteOnlyAuthTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    public function setUp(): void
    {
        putenv('SENDPORTAL_REGISTER=false');
        putenv('SENDPORTAL_INVITE=true');
        putenv('SENDPORTAL_PASSWORD_RESET=true');

        parent::setUp();

        Mail::fake();
    }

    #[Test]
    public function open_register_form_is_not_available_without_invitation(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Open Signup',
            'email' => $this->faker->safeEmail(),
            'password' => 'password123',
            'company_name' => 'Acme',
        ])->assertRedirect();
    }

    #[Test]
    public function login_page_does_not_link_to_public_register(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertDontSee(__('Don\'t have an account?'));
        $response->assertDontSee(route('register'), false);
    }

    #[Test]
    public function invitee_can_open_register_with_valid_invitation(): void
    {
        $workspace = Workspace::factory()->create();
        $invitation = Invitation::factory()->create([
            'workspace_id' => $workspace->id,
        ]);

        $this->get(route('register').'?invitation='.$invitation->token)
            ->assertOk()
            ->assertSee(__('Register'));
    }

    #[Test]
    public function invitee_can_register_and_join_workspace(): void
    {
        Event::fake();

        $workspace = Workspace::factory()->create();
        $invitation = Invitation::factory()->create([
            'workspace_id' => $workspace->id,
        ]);

        $postData = [
            'name' => $this->faker->name(),
            'email' => $invitation->email,
            'password' => 'password123',
            'invitation' => $invitation->token,
        ];

        $response = $this->post(route('register'), $postData);

        $response->assertSessionHasNoErrors();

        /** @var User|null $user */
        $user = User::where('email', $postData['email'])->first();

        self::assertNotNull($user);
        self::assertTrue($user->onWorkspace($workspace));
    }

    #[Test]
    public function workspace_owner_sees_invite_form(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();

        $this->actingAs($user);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee(__('Invite User'))
            ->assertSee(__('Send Invite'))
            ->assertDontSee('enable registration in the Sendportal configuration file');
    }

    #[Test]
    public function workspace_owner_can_send_invite(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();

        $email = $this->faker->safeEmail();

        $this->actingAs($user);
        $response = $this->post(route('users.invitations.store'), [
            'email' => $email,
        ]);

        $response->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('invitations', [
            'workspace_id' => $workspace->id,
            'email' => $email,
            'user_id' => null,
        ]);
    }
}
