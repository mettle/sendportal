<?php

declare(strict_types=1);

namespace Tests\Feature\Webhooks;

use App\Models\SesBounce;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\UnsubscribeEventType;
use Tests\TestCase;

class SesBounceTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_permanent_bounce_is_stored_and_suppresses_subscriber(): void
    {
        [$workspace, $user, $subscriber, $message] = $this->createSubscriberMessage();

        $this->postBounce($message->message_id, 'Permanent')->assertOk();

        $subscriber->refresh();
        $message->refresh();

        $this->assertNotNull($message->bounced_at);
        $this->assertNotNull($subscriber->unsubscribed_at);
        $this->assertSame(UnsubscribeEventType::BOUNCE, (int) $subscriber->unsubscribe_event_id);
        $this->assertDatabaseHas('sendportal_ses_bounces', [
            'workspace_id' => $workspace->id,
            'subscriber_id' => $subscriber->id,
            'message_id' => $message->id,
            'bounce_type' => SesBounce::PERMANENT,
        ]);
        $this->assertSame(0, $this->softBounceCount($subscriber));
    }

    public function test_transient_bounce_is_stored_without_suppressing_subscriber(): void
    {
        [$workspace, $user, $subscriber, $message] = $this->createSubscriberMessage();

        $this->postBounce($message->message_id, 'Transient')->assertOk();

        $subscriber->refresh();
        $message->refresh();

        $this->assertNull($message->bounced_at);
        $this->assertNull($subscriber->unsubscribed_at);
        $this->assertDatabaseHas('sendportal_ses_bounces', [
            'workspace_id' => $workspace->id,
            'subscriber_id' => $subscriber->id,
            'message_id' => $message->id,
            'bounce_type' => SesBounce::TRANSIENT,
        ]);
        $this->assertSame(1, $this->softBounceCount($subscriber));
    }

    public function test_undetermined_bounce_is_stored_without_suppressing_or_counting_as_soft(): void
    {
        [$workspace, $user, $subscriber, $message] = $this->createSubscriberMessage();

        $this->postBounce($message->message_id, 'Undetermined')->assertOk();

        $subscriber->refresh();
        $message->refresh();

        $this->assertNull($message->bounced_at);
        $this->assertNull($subscriber->unsubscribed_at);
        $this->assertDatabaseHas('sendportal_ses_bounces', [
            'workspace_id' => $workspace->id,
            'subscriber_id' => $subscriber->id,
            'message_id' => $message->id,
            'bounce_type' => SesBounce::UNDETERMINED,
        ]);
        $this->assertSame(0, $this->softBounceCount($subscriber));
    }

    public function test_third_transient_bounce_suppresses_subscriber(): void
    {
        [$workspace, $user, $subscriber] = $this->createSubscriberMessage();

        $this->postBounce($this->createMessageFor($subscriber)->message_id, 'Transient')->assertOk();
        $this->postBounce($this->createMessageFor($subscriber)->message_id, 'Transient')->assertOk();

        $subscriber->refresh();
        $this->assertNull($subscriber->unsubscribed_at);
        $this->assertSame(2, $this->softBounceCount($subscriber));

        $this->postBounce($this->createMessageFor($subscriber)->message_id, 'Transient')->assertOk();

        $subscriber->refresh();
        $this->assertNotNull($subscriber->unsubscribed_at);
        $this->assertSame(UnsubscribeEventType::BOUNCE, (int) $subscriber->unsubscribe_event_id);
        $this->assertSame(3, $this->softBounceCount($subscriber));
        $this->assertSame($workspace->id, $subscriber->workspace_id);
    }

    public function test_undetermined_bounces_do_not_count_toward_soft_bounce_suppression(): void
    {
        [, , $subscriber] = $this->createSubscriberMessage();

        $this->postBounce($this->createMessageFor($subscriber)->message_id, 'Transient')->assertOk();
        $this->postBounce($this->createMessageFor($subscriber)->message_id, 'Transient')->assertOk();
        $this->postBounce($this->createMessageFor($subscriber)->message_id, 'Undetermined')->assertOk();
        $this->postBounce($this->createMessageFor($subscriber)->message_id, 'Undetermined')->assertOk();

        $subscriber->refresh();
        $this->assertNull($subscriber->unsubscribed_at);
        $this->assertSame(2, $this->softBounceCount($subscriber));
    }

    public function test_duplicate_transient_webhook_does_not_increment_soft_bounce_count(): void
    {
        [, , $subscriber, $message] = $this->createSubscriberMessage();

        $this->postBounce($message->message_id, 'Transient')->assertOk();
        $this->postBounce($message->message_id, 'Transient')->assertOk();

        $this->assertSame(1, SesBounce::query()->where('message_id', $message->id)->count());
        $this->assertSame(1, $this->softBounceCount($subscriber));
        $this->assertNull($subscriber->fresh()->unsubscribed_at);
    }

    public function test_subscriber_page_shows_bounce_type_and_soft_count_in_english_and_dutch(): void
    {
        [, $user, $subscriber, $message] = $this->createSubscriberMessage();

        $this->postBounce($message->message_id, 'Transient')->assertOk();

        $this->loginUser($user);
        $user->locale = 'en';
        $user->save();

        $english = $this->get(route('sendportal.subscribers.show', $subscriber->id));
        $english->assertOk();
        $english->assertSee('Bounce type');
        $english->assertSee('Transient');
        $english->assertSee('Soft bounce count');
        $english->assertSee('>1<', false);

        $user->locale = 'nl';
        $user->save();

        $dutch = $this->get(route('sendportal.subscribers.show', $subscriber->id));
        $dutch->assertOk();
        $dutch->assertSee('Bounce-type');
        $dutch->assertSee('Tijdelijk');
        $dutch->assertSee('Aantal zachte bounces');
    }

    /**
     * @return array{0: \App\Models\Workspace, 1: \App\Models\User, 2: Subscriber, 3: Message}
     */
    private function createSubscriberMessage(): array
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);

        $subscriber = Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'unsubscribed_at' => null,
        ]);

        return [$workspace, $user, $subscriber, $this->createMessageFor($subscriber)];
    }

    private function createMessageFor(Subscriber $subscriber): Message
    {
        return Message::factory()->create([
            'workspace_id' => $subscriber->workspace_id,
            'subscriber_id' => $subscriber->id,
            'message_id' => Str::random(24),
        ]);
    }

    private function postBounce(string $sesMessageId, string $bounceType)
    {
        return $this->json('POST', route('sendportal.api.webhooks.aws'), [
            'Type' => 'Notification',
            'Message' => json_encode([
                'eventType' => 'Bounce',
                'mail' => [
                    'messageId' => $sesMessageId,
                ],
                'bounce' => [
                    'bounceType' => $bounceType,
                    'timestamp' => now()->toIso8601String(),
                ],
            ]),
        ]);
    }

    private function softBounceCount(Subscriber $subscriber): int
    {
        return SesBounce::query()
            ->where('workspace_id', $subscriber->workspace_id)
            ->where('subscriber_id', $subscriber->id)
            ->where('bounce_type', SesBounce::TRANSIENT)
            ->count();
    }
}
