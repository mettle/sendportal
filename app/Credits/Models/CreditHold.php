<?php

declare(strict_types=1);

namespace App\Credits\Models;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Sendportal\Base\Models\Campaign;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int $campaign_id
 * @property int $amount
 * @property int $consumed
 * @property string $status
 */
class CreditHold extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_SETTLED = 'settled';

    public const STATUS_RELEASED = 'released';

    protected $fillable = [
        'workspace_id',
        'campaign_id',
        'amount',
        'consumed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'workspace_id' => 'int',
            'campaign_id' => 'int',
            'amount' => 'int',
            'consumed' => 'int',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function remaining(): int
    {
        return max(0, $this->amount - $this->consumed);
    }
}
