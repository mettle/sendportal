<?php

declare(strict_types=1);

namespace App\Credits\Observers;

use App\Credits\Services\CreditService;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;

class MessageCreditObserver
{
    public function __construct(private readonly CreditService $credits)
    {
    }

    public function updated(Message $message): void
    {
        if (! $message->wasChanged('sent_at') || $message->sent_at === null) {
            return;
        }

        if ($message->getOriginal('sent_at') !== null) {
            return;
        }

        if ($message->source_type !== Campaign::class) {
            return;
        }

        $this->credits->recordConsumption((int) $message->source_id);
    }
}
