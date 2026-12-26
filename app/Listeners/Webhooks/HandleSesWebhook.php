<?php

declare(strict_types=1);

namespace App\Listeners\Webhooks;

use App\Services\Webhooks\EmailWebhookService;
use Carbon\Carbon;
use Exception;
use GuzzleHttp\Client;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Sendportal\Base\Events\Webhooks\SesWebhookReceived;

class HandleSesWebhook implements ShouldQueue
{
    /** @var string */
    public $queue = 'sendportal-webhook-process';

    public function __construct(private EmailWebhookService $emailWebhookService)
    {
    }

    /**
     * @throws Exception
     */
    public function handle(SesWebhookReceived $event): void
    {
        if ($event->payloadType === 'SubscriptionConfirmation') {
            $subscribeUrl = Arr::get($event->payload, 'SubscribeURL');

            $httpClient = new Client();
            $httpClient->get($subscribeUrl);

            Log::info('subscribing', ['url' => $subscribeUrl]);

            return;
        }

        $payload = json_decode(Arr::get($event->payload, 'Message'), true);

        if (! $payload) {
            return;
        }

        $this->processEmailEvent($payload);
    }

    /**
     * @throws Exception
     */
    private function processEmailEvent(array $event): void
    {
        /** @var string|null $messageId */
        $messageId = $event['mail']['messageId'] ?? null;

        /** @var string|null $eventType */
        $eventType = $event['eventType'] ?? null;

        if (! $eventType || ! $messageId) {
            return;
        }

        $eventType = strtolower($eventType);

        switch ($eventType) {
            case 'click':
                $this->handleClick($messageId, $event);
                break;

            case 'open':
                $this->handleOpen($messageId, $event);
                break;

            case 'reject':
                $this->handleReject($messageId, $event);
                break;

            case 'delivery':
                $this->handleDelivery($messageId, $event);
                break;

            case 'complaint':
                $this->handleComplaint($messageId, $event);
                break;

            case 'bounce':
                $this->handleBounce($messageId, $event);
                break;
        }
    }

    /**
     * @throws Exception
     */
    private function handleClick(string $messageId, array $event): void
    {
        $link = Arr::get($event, 'click.link');
        $timestamp = Carbon::parse(Arr::get($event, 'click.timestamp'));

        $this->emailWebhookService->handleClick($messageId, $timestamp, $link);
    }

    /**
     * @throws Exception
     */
    private function handleOpen(string $messageId, array $event): void
    {
        $ipAddress = Arr::get($event, 'open.ipAddress');
        $timestamp = Carbon::parse(Arr::get($event, 'open.timestamp'));

        $this->emailWebhookService->handleOpen($messageId, $timestamp, $ipAddress);
    }

    private function handleReject(string $messageId, array $event): void
    {
    }

    private function handleDelivery(string $messageId, array $event): void
    {
        $timestamp = Carbon::parse(Arr::get($event, 'delivery.timestamp'));

        $this->emailWebhookService->handleDelivery($messageId, $timestamp);
    }

    private function handleComplaint(string $messageId, array $event): void
    {
        $timestamp = Carbon::parse(Arr::get($event, 'complaint.timestamp'));

        $this->emailWebhookService->handleComplaint($messageId, $timestamp);
    }

    private function handleBounce(string $messageId, array $event): void
    {
        $bounceType = Arr::get($event, 'bounce.bounceType');
        $timestamp = Carbon::parse(Arr::get($event, 'bounce.timestamp'));

        $this->emailWebhookService->handleSesBounce($messageId, $timestamp, $bounceType);
    }
}
