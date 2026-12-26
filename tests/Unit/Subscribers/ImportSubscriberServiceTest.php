<?php

declare(strict_types=1);

namespace Tests\Unit\Subscribers;

use App\Services\Subscribers\ImportResult;
use App\Services\Subscribers\ImportSubscriberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\UnsubscribeEventType;
use Tests\TestCase;

class ImportSubscriberServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_new_subscriber(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);
        $service = app(ImportSubscriberService::class);

        $result = $service->import($workspace->id, [
            'email' => 'new@example.com',
            'first_name' => 'New',
            'last_name' => 'User',
            'tags' => [],
        ]);

        $this->assertSame(ImportResult::CREATED, $result->status);
        $this->assertDatabaseHas('sendportal_subscribers', [
            'workspace_id' => $workspace->id,
            'email' => 'new@example.com',
            'unsubscribed_at' => null,
        ]);
    }

    public function test_it_updates_an_active_subscriber_by_email(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);
        $subscriber = Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'active@example.com',
            'first_name' => 'Old',
            'unsubscribed_at' => null,
        ]);

        $service = app(ImportSubscriberService::class);
        $result = $service->import($workspace->id, [
            'email' => 'active@example.com',
            'first_name' => 'Updated',
            'last_name' => 'Name',
            'tags' => [],
        ]);

        $this->assertSame(ImportResult::UPDATED, $result->status);
        $this->assertSame('Updated', $subscriber->fresh()->first_name);
        $this->assertNull($subscriber->fresh()->unsubscribed_at);
    }

    public function test_it_skips_unsubscribed_subscribers_and_does_not_resubscribe(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);
        $unsubscribedAt = now()->subDay();

        $subscriber = Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'gone@example.com',
            'first_name' => 'Keep',
            'unsubscribed_at' => $unsubscribedAt,
            'unsubscribe_event_id' => UnsubscribeEventType::MANUAL_BY_SUBSCRIBER,
        ]);

        $service = app(ImportSubscriberService::class);
        $result = $service->import($workspace->id, [
            'email' => 'gone@example.com',
            'first_name' => 'ShouldNotChange',
            'last_name' => 'Nope',
            'tags' => [],
            'unsubscribed_at' => null,
            'unsubscribe_event_id' => null,
        ]);

        $this->assertTrue($result->wasSkipped());
        $fresh = $subscriber->fresh();
        $this->assertSame('Keep', $fresh->first_name);
        $this->assertNotNull($fresh->unsubscribed_at);
        $this->assertSame(UnsubscribeEventType::MANUAL_BY_SUBSCRIBER, $fresh->unsubscribe_event_id);
    }

    public function test_it_skips_bounced_and_complained_subscribers(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);
        $service = app(ImportSubscriberService::class);

        foreach ([UnsubscribeEventType::BOUNCE, UnsubscribeEventType::COMPLAINT] as $eventId) {
            $email = "suppressed-{$eventId}@example.com";
            Subscriber::factory()->create([
                'workspace_id' => $workspace->id,
                'email' => $email,
                'unsubscribed_at' => now(),
                'unsubscribe_event_id' => $eventId,
            ]);

            $result = $service->import($workspace->id, [
                'email' => $email,
                'first_name' => 'X',
                'tags' => [],
            ]);

            $this->assertTrue($result->wasSkipped(), "Expected skip for event {$eventId}");
            $this->assertNotNull(Subscriber::query()->where('email', $email)->first()->unsubscribed_at);
        }
    }
}
