<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\Subscriber;

/**
 * @property int $id
 * @property int $workspace_id
 * @property int $subscriber_id
 * @property int $message_id
 * @property string $bounce_type
 * @property Carbon $bounced_at
 */
class SesBounce extends Model
{
    public const PERMANENT = 'Permanent';
    public const TRANSIENT = 'Transient';
    public const UNDETERMINED = 'Undetermined';

    /** @var string */
    protected $table = 'sendportal_ses_bounces';

    /** @var array<int, string> */
    protected $fillable = [
        'workspace_id',
        'subscriber_id',
        'message_id',
        'bounce_type',
        'bounced_at',
    ];

    public function casts(): array
    {
        return [
            'bounced_at' => 'datetime',
        ];
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public static function normalizeType(?string $bounceType): string
    {
        return match (strtolower((string) $bounceType)) {
            'permanent' => self::PERMANENT,
            'transient' => self::TRANSIENT,
            default => self::UNDETERMINED,
        };
    }

    public static function labelFor(?string $bounceType): string
    {
        return match ($bounceType) {
            self::PERMANENT => __('Permanent'),
            self::TRANSIENT => __('Transient'),
            self::UNDETERMINED => __('Undetermined'),
            default => __('None'),
        };
    }
}
