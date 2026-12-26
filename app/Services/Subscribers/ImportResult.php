<?php

declare(strict_types=1);

namespace App\Services\Subscribers;

use Sendportal\Base\Models\Subscriber;

final class ImportResult
{
    public const CREATED = 'created';
    public const UPDATED = 'updated';
    public const SKIPPED = 'skipped';

    private function __construct(
        public readonly string $status,
        public readonly ?Subscriber $subscriber = null,
    ) {
    }

    public static function created(Subscriber $subscriber): self
    {
        return new self(self::CREATED, $subscriber);
    }

    public static function updated(Subscriber $subscriber): self
    {
        return new self(self::UPDATED, $subscriber);
    }

    public static function skipped(?Subscriber $subscriber = null): self
    {
        return new self(self::SKIPPED, $subscriber);
    }

    public function wasSkipped(): bool
    {
        return $this->status === self::SKIPPED;
    }
}
