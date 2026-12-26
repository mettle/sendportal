<?php

declare(strict_types=1);

namespace Tests\Feature\Campaigns;

use App\Models\SesBounce;
use App\Services\Campaigns\CampaignBounceOverviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\Subscriber;
use Tests\TestCase;

class CampaignBounceOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_hard_soft_and_complaint_rates_from_ses_data(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);

        $campaign = $this->createSentCampaign($workspace->id);
        $otherCampaign = $this->createSentCampaign($workspace->id);

        $hard = $this->createSentMessage($campaign);
        $soft = $this->createSentMessage($campaign);
        $undetermined = $this->createSentMessage($campaign);
        $complaint = $this->createSentMessage($campaign);
        $ok = $this->createSentMessage($campaign);
        $otherHard = $this->createSentMessage($otherCampaign);

        $this->postBounce($hard->message_id, 'Permanent')->assertOk();
        $this->postBounce($soft->message_id, 'Transient')->assertOk();
        $this->postBounce($undetermined->message_id, 'Undetermined')->assertOk();
        $this->postComplaint($complaint->message_id)->assertOk();
        $this->postBounce($otherHard->message_id, 'Permanent')->assertOk();

        $this->assertNotNull($ok->id);

        $overview = app(CampaignBounceOverviewService::class)->forCampaign($campaign);

        $this->assertSame(5, $overview['sent']);
        $this->assertSame(1, $overview['hard_bounces']);
        $this->assertSame(1, $overview['soft_bounces']);
        $this->assertSame(1, $overview['complaints']);
        $this->assertEquals(0.2, $overview['hard_bounce_rate']);
        $this->assertEquals(0.2, $overview['soft_bounce_rate']);
        $this->assertEquals(0.2, $overview['complaint_rate']);
    }

    public function test_counts_complained_at_without_ses_complaint_reason(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);

        $campaign = $this->createSentCampaign($workspace->id);
        $message = $this->createSentMessage($campaign);
        $message->forceFill(['complained_at' => now()])->save();

        $overview = app(CampaignBounceOverviewService::class)->forCampaign($campaign);

        $this->assertSame(1, $overview['complaints']);
        $this->assertEquals(1.0, $overview['complaint_rate']);
    }

    public function test_zero_sent_messages_yield_zero_rates(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);

        $campaign = $this->createSentCampaign($workspace->id);

        $overview = app(CampaignBounceOverviewService::class)->forCampaign($campaign);

        $this->assertSame(0, $overview['sent']);
        $this->assertSame(0, $overview['hard_bounces']);
        $this->assertSame(0, $overview['soft_bounces']);
        $this->assertSame(0, $overview['complaints']);
        $this->assertSame(0.0, $overview['hard_bounce_rate']);
        $this->assertSame(0.0, $overview['soft_bounce_rate']);
        $this->assertSame(0.0, $overview['complaint_rate']);
    }

    public function test_report_page_shows_english_and_dutch_bounce_overview(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);

        $campaign = $this->createSentCampaign($workspace->id);
        $hard = $this->createSentMessage($campaign);
        $soft = $this->createSentMessage($campaign);
        $complaint = $this->createSentMessage($campaign);
        $this->createSentMessage($campaign);

        $this->postBounce($hard->message_id, 'Permanent')->assertOk();
        $this->postBounce($soft->message_id, 'Transient')->assertOk();
        $this->postComplaint($complaint->message_id)->assertOk();

        $user->locale = 'en';
        $user->save();

        $english = $this->get(route('sendportal.campaigns.reports.index', $campaign->id));
        $english->assertOk();
        $english->assertSee('Bounces and complaints');
        $english->assertSee('Hard bounces');
        $english->assertSee('Soft bounces');
        $english->assertSee('Spam complaints');
        $english->assertSee('Hard bounce rate');
        $english->assertSee('Soft bounce rate');
        $english->assertSee('Spam complaint rate');
        $english->assertSee('25.0%');
        $this->assertSame(1, substr_count($english->getContent(), 'data-testid="campaign-bounce-overview"'));

        $user->locale = 'nl';
        $user->save();

        $dutch = $this->get(route('sendportal.campaigns.reports.index', $campaign->id));
        $dutch->assertOk();
        $dutch->assertSee('Bounces en klachten');
        $dutch->assertSee('Harde bounces');
        $dutch->assertSee('Zachte bounces');
        $dutch->assertSee('Spamklachten');
        $dutch->assertSee('Hard bouncepercentage');
        $dutch->assertSee('Zacht bouncepercentage');
        $dutch->assertSee('Spamklachtpercentage');
        $dutch->assertSee('25.0%');
    }

    public function test_does_not_count_other_workspace_bounces(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);
        $campaign = $this->createSentCampaign($workspace->id);
        $this->createSentMessage($campaign);

        [$otherWorkspace] = $this->createUserAndWorkspace();
        $otherCampaign = $this->createSentCampaign($otherWorkspace->id);
        $otherMessage = $this->createSentMessage($otherCampaign, $otherWorkspace->id);
        SesBounce::query()->create([
            'workspace_id' => $otherWorkspace->id,
            'subscriber_id' => $otherMessage->subscriber_id,
            'message_id' => $otherMessage->id,
            'bounce_type' => SesBounce::PERMANENT,
            'bounced_at' => now(),
        ]);

        $overview = app(CampaignBounceOverviewService::class)->forCampaign($campaign);

        $this->assertSame(1, $overview['sent']);
        $this->assertSame(0, $overview['hard_bounces']);
    }

    private function createSentCampaign(int $workspaceId): Campaign
    {
        return Campaign::factory()->sent()->create([
            'workspace_id' => $workspaceId,
        ]);
    }

    private function createSentMessage(Campaign $campaign, ?int $workspaceId = null): Message
    {
        $workspaceId = $workspaceId ?? (int) $campaign->workspace_id;

        $subscriber = Subscriber::factory()->create([
            'workspace_id' => $workspaceId,
            'unsubscribed_at' => null,
            'unsubscribe_event_id' => null,
        ]);

        return Message::factory()->create([
            'workspace_id' => $workspaceId,
            'subscriber_id' => $subscriber->id,
            'source_type' => Campaign::class,
            'source_id' => $campaign->id,
            'message_id' => Str::random(24),
            'sent_at' => now(),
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

    private function postComplaint(string $sesMessageId)
    {
        return $this->json('POST', route('sendportal.api.webhooks.aws'), [
            'Type' => 'Notification',
            'Message' => json_encode([
                'eventType' => 'Complaint',
                'mail' => [
                    'messageId' => $sesMessageId,
                ],
                'complaint' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ]),
        ]);
    }
}
