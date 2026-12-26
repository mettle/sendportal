<?php

declare(strict_types=1);

namespace App\Services\Suppression;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\UnsubscribeEventType;

class SuppressionOverviewService
{
    /**
     * @return array{total: int, bounced: int, complained: int, unsubscribed: int}
     */
    public function counts(int $workspaceId): array
    {
        $base = Subscriber::query()
            ->where('workspace_id', $workspaceId)
            ->whereNotNull('unsubscribed_at');

        $bounced = (clone $base)->where('unsubscribe_event_id', UnsubscribeEventType::BOUNCE)->count();
        $complained = (clone $base)->where('unsubscribe_event_id', UnsubscribeEventType::COMPLAINT)->count();
        $unsubscribed = (clone $base)->whereIn('unsubscribe_event_id', [
            UnsubscribeEventType::MANUAL_BY_ADMIN,
            UnsubscribeEventType::MANUAL_BY_SUBSCRIBER,
        ])->count();

        // Include rows with an unexpected/null event id in the total.
        $total = (clone $base)->count();

        return [
            'total' => $total,
            'bounced' => $bounced,
            'complained' => $complained,
            'unsubscribed' => $unsubscribed,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, Subscriber>
     */
    public function paginate(int $workspaceId, ?string $filter = null, int $perPage = 25): LengthAwarePaginator
    {
        $query = Subscriber::query()
            ->where('workspace_id', $workspaceId)
            ->whereNotNull('unsubscribed_at')
            ->orderByDesc('unsubscribed_at');

        $filter = $filter ?: 'all';

        match ($filter) {
            'bounced' => $query->where('unsubscribe_event_id', UnsubscribeEventType::BOUNCE),
            'complained' => $query->where('unsubscribe_event_id', UnsubscribeEventType::COMPLAINT),
            'unsubscribed' => $query->whereIn('unsubscribe_event_id', [
                UnsubscribeEventType::MANUAL_BY_ADMIN,
                UnsubscribeEventType::MANUAL_BY_SUBSCRIBER,
            ]),
            default => null,
        };

        return $query->paginate($perPage)->withQueryString();
    }

    public function reasonLabel(?int $eventId): string
    {
        return match ($eventId) {
            UnsubscribeEventType::BOUNCE => __('Bounced'),
            UnsubscribeEventType::COMPLAINT => __('Complained'),
            UnsubscribeEventType::MANUAL_BY_ADMIN => __('Unsubscribed (admin)'),
            UnsubscribeEventType::MANUAL_BY_SUBSCRIBER => __('Unsubscribed (subscriber)'),
            default => __('Unsubscribed'),
        };
    }

    /**
     * Latest bounce/complaint signal from message-level data for a workspace.
     *
     * @return array{message_bounces: int, message_complaints: int}
     */
    public function messageSignals(int $workspaceId): array
    {
        $bounces = (int) DB::table('sendportal_messages')
            ->where('workspace_id', $workspaceId)
            ->whereNotNull('bounced_at')
            ->count();

        $complaints = (int) DB::table('sendportal_messages')
            ->where('workspace_id', $workspaceId)
            ->whereNotNull('complained_at')
            ->count();

        return [
            'message_bounces' => $bounces,
            'message_complaints' => $complaints,
        ];
    }
}
