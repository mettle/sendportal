<?php

declare(strict_types=1);

namespace App\Credits\Services;

use Sendportal\Base\Interfaces\QuotaServiceInterface;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Services\QuotaService;

class CreditQuotaService implements QuotaServiceInterface
{
    public function __construct(
        private readonly CreditService $credits,
        private readonly QuotaService $providerQuota,
    ) {
    }

    public function exceedsQuota(EmailService $emailService, int $messageCount): bool
    {
        if ($messageCount > $this->credits->available((int) $emailService->workspace_id)) {
            return true;
        }

        return $this->providerQuota->exceedsQuota($emailService, $messageCount);
    }
}
