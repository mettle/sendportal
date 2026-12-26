<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Credits\Services\CreditService;
use Illuminate\Console\Command;

class SettleCreditsCommand extends Command
{
    protected $signature = 'credits:settle';

    protected $description = 'Settle credit holds for completed or cancelled campaigns';

    public function handle(CreditService $credits): int
    {
        $settled = $credits->settleDueHolds();

        $this->info("Settled {$settled} credit hold(s).");

        return self::SUCCESS;
    }
}
