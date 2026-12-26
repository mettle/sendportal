<?php

declare(strict_types=1);

namespace App\Services\Webhooks;

use App\Models\SesBounce;
use Carbon\Carbon;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\UnsubscribeEventType;
use Sendportal\Base\Services\Webhooks\EmailWebhookService as CoreEmailWebhookService;

class EmailWebhookService extends CoreEmailWebhookService
{
    public const SOFT_BOUNCE_SUPPRESS_AFTER = 3;

    public function handleSesBounce(string $messageId, Carbon $timestamp, ?string $bounceType): void
    {
        /** @var Message|null $message */
        $message = Message::where('message_id', $messageId)->first();

        if (! $message) {
            return;
        }

        $normalized = SesBounce::normalizeType($bounceType);

        SesBounce::query()->firstOrCreate(
            ['message_id' => $message->id],
            [
                'workspace_id' => $message->workspace_id,
                'subscriber_id' => $message->subscriber_id,
                'bounce_type' => $normalized,
                'bounced_at' => $timestamp,
            ]
        );

        if ($normalized === SesBounce::PERMANENT) {
            $this->handlePermanentBounce($messageId, $timestamp);

            return;
        }

        if ($normalized !== SesBounce::TRANSIENT) {
            return;
        }

        $transientCount = SesBounce::query()
            ->where('workspace_id', $message->workspace_id)
            ->where('subscriber_id', $message->subscriber_id)
            ->where('bounce_type', SesBounce::TRANSIENT)
            ->count();

        if ($transientCount >= self::SOFT_BOUNCE_SUPPRESS_AFTER) {
            $this->unsubscribe($messageId, UnsubscribeEventType::BOUNCE);
        }
    }
}
