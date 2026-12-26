<?php

declare(strict_types=1);

namespace App\Services\Campaigns;

use App\Models\SesBounce;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\UnsubscribeEventType;

class CampaignBounceOverviewService
{
    /**
     * MailerLite-style delivery issue counts for one campaign.
     *
     * Hard = SES Permanent. Soft = SES Transient. Undetermined is ignored.
     * Complaints use stored message data (complained_at, or the SES webhook
     * path that writes unsubscribed_at and subscriber reason Complained).
     *
     * @return array{
     *     sent: int,
     *     hard_bounces: int,
     *     soft_bounces: int,
     *     complaints: int,
     *     hard_bounce_rate: float,
     *     soft_bounce_rate: float,
     *     complaint_rate: float
     * }
     */
    public function forCampaign(Campaign $campaign): array
    {
        $workspaceId = (int) $campaign->workspace_id;
        $campaignId = (int) $campaign->id;

        $sent = (int) DB::table('sendportal_messages')
            ->where('workspace_id', $workspaceId)
            ->where('source_type', Campaign::class)
            ->where('source_id', $campaignId)
            ->whereNotNull('sent_at')
            ->count();

        $hard = 0;
        $soft = 0;

        if (Schema::hasTable('sendportal_ses_bounces')) {
            $counts = DB::table('sendportal_ses_bounces')
                ->join('sendportal_messages', 'sendportal_messages.id', '=', 'sendportal_ses_bounces.message_id')
                ->where('sendportal_messages.workspace_id', $workspaceId)
                ->where('sendportal_messages.source_type', Campaign::class)
                ->where('sendportal_messages.source_id', $campaignId)
                ->whereIn('sendportal_ses_bounces.bounce_type', [SesBounce::PERMANENT, SesBounce::TRANSIENT])
                ->selectRaw('sendportal_ses_bounces.bounce_type as bounce_type, count(*) as aggregate')
                ->groupBy('sendportal_ses_bounces.bounce_type')
                ->pluck('aggregate', 'bounce_type');

            $hard = (int) ($counts[SesBounce::PERMANENT] ?? 0);
            $soft = (int) ($counts[SesBounce::TRANSIENT] ?? 0);
        }

        $complaints = (int) DB::table('sendportal_messages')
            ->leftJoin('sendportal_subscribers', 'sendportal_subscribers.id', '=', 'sendportal_messages.subscriber_id')
            ->where('sendportal_messages.workspace_id', $workspaceId)
            ->where('sendportal_messages.source_type', Campaign::class)
            ->where('sendportal_messages.source_id', $campaignId)
            ->where(function ($query) {
                $query->whereNotNull('sendportal_messages.complained_at')
                    ->orWhere(function ($inner) {
                        $inner->whereNotNull('sendportal_messages.unsubscribed_at')
                            ->where('sendportal_subscribers.unsubscribe_event_id', UnsubscribeEventType::COMPLAINT);
                    });
            })
            ->count();

        return [
            'sent' => $sent,
            'hard_bounces' => $hard,
            'soft_bounces' => $soft,
            'complaints' => $complaints,
            'hard_bounce_rate' => $this->rate($hard, $sent),
            'soft_bounce_rate' => $this->rate($soft, $sent),
            'complaint_rate' => $this->rate($complaints, $sent),
        ];
    }

    private function rate(int $count, int $sent): float
    {
        if ($sent <= 0) {
            return 0.0;
        }

        return $count / $sent;
    }
}
