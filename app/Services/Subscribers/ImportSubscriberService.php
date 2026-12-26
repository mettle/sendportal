<?php

declare(strict_types=1);

namespace App\Services\Subscribers;

use Exception;
use Illuminate\Support\Arr;
use Sendportal\Base\Repositories\Subscribers\SubscriberTenantRepositoryInterface;

/**
 * CSV/list import that never re-subscribes suppressed addresses.
 *
 * Existing subscribers with unsubscribed_at set (bounce, complaint, or manual
 * unsubscribe) are skipped entirely. Status fields are stripped from inbound
 * row data so an import cannot clear suppression.
 */
class ImportSubscriberService
{
    public function __construct(
        protected SubscriberTenantRepositoryInterface $subscribers,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws Exception
     */
    public function import(int $workspaceId, array $data): ImportResult
    {
        $data = Arr::except($data, ['unsubscribed_at', 'unsubscribe_event_id']);

        $subscriber = null;

        if (! empty(Arr::get($data, 'id'))) {
            $subscriber = $this->subscribers->findBy($workspaceId, 'id', $data['id'], ['tags']);
        }

        if (! $subscriber) {
            $subscriber = $this->subscribers->findBy($workspaceId, 'email', Arr::get($data, 'email'), ['tags']);
        }

        if ($subscriber && $subscriber->unsubscribed_at !== null) {
            return ImportResult::skipped($subscriber);
        }

        $wasExisting = $subscriber !== null;

        if (! $subscriber) {
            $subscriber = $this->subscribers->store($workspaceId, Arr::except($data, ['id', 'tags']));
        }

        $data['tags'] = array_merge($subscriber->tags->pluck('id')->toArray(), Arr::get($data, 'tags', []));

        $this->subscribers->update($workspaceId, $subscriber->id, $data);

        return $wasExisting
            ? ImportResult::updated($subscriber)
            : ImportResult::created($subscriber);
    }
}
