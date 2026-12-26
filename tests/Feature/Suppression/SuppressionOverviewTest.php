<?php

declare(strict_types=1);

namespace Tests\Feature\Suppression;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\UnsubscribeEventType;
use Tests\TestCase;

class SuppressionOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_suppression_overview(): void
    {
        $this->assertLoginRedirect($this->get(route('suppression.overview')));
    }

    public function test_workspace_user_sees_suppression_counts_and_rows(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);

        Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'bounce@example.com',
            'unsubscribed_at' => now(),
            'unsubscribe_event_id' => UnsubscribeEventType::BOUNCE,
        ]);
        Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'complaint@example.com',
            'unsubscribed_at' => now(),
            'unsubscribe_event_id' => UnsubscribeEventType::COMPLAINT,
        ]);
        Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'manual@example.com',
            'unsubscribed_at' => now(),
            'unsubscribe_event_id' => UnsubscribeEventType::MANUAL_BY_ADMIN,
        ]);
        Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'active@example.com',
            'unsubscribed_at' => null,
        ]);

        $response = $this->get(route('suppression.overview'));

        $response->assertOk();
        $response->assertSee('bounce@example.com');
        $response->assertSee('complaint@example.com');
        $response->assertSee('manual@example.com');
        $response->assertDontSee('active@example.com');
    }

    public function test_filter_limits_to_bounced_subscribers(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);

        Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'bounce@example.com',
            'unsubscribed_at' => now(),
            'unsubscribe_event_id' => UnsubscribeEventType::BOUNCE,
        ]);
        Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'manual@example.com',
            'unsubscribed_at' => now(),
            'unsubscribe_event_id' => UnsubscribeEventType::MANUAL_BY_SUBSCRIBER,
        ]);

        $response = $this->get(route('suppression.overview', ['filter' => 'bounced']));

        $response->assertOk();
        $response->assertSee('bounce@example.com');
        $response->assertDontSee('manual@example.com');
    }
}
