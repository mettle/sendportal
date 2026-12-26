<?php

declare(strict_types=1);

namespace App\AiMailing\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Local registry of Anthropic Skills usable by the AI mailing generator.
 *
 * @property int $id
 * @property string $name
 * @property string $anthropic_skill_id
 * @property string $version
 * @property bool $is_default
 */
class AiSkill extends Model
{
    protected $table = 'ai_skills';

    protected $fillable = [
        'name',
        'anthropic_skill_id',
        'version',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'bool',
        ];
    }

    /**
     * Anthropic container skill type: pre-built short ids vs custom skill_… ids.
     */
    public function containerType(): string
    {
        $id = strtolower(trim($this->anthropic_skill_id));

        if (in_array($id, ['pptx', 'xlsx', 'docx', 'pdf'], true)) {
            return 'anthropic';
        }

        return 'custom';
    }

    /**
     * @return array{type: string, skill_id: string, version: string}
     */
    public function toContainerSkill(): array
    {
        $raw = trim($this->version);
        $normalized = strtolower($raw);

        // Anthropic accepts "latest" or skver_/date ids — not labels like "V1".
        if ($raw === '' || in_array($normalized, ['latest', 'v1', 'v2', 'current', 'default'], true)) {
            $raw = 'latest';
        }

        return [
            'type' => $this->containerType(),
            'skill_id' => trim($this->anthropic_skill_id),
            'version' => $raw,
        ];
    }

    public static function markDefault(?self $skill): void
    {
        static::query()->where('is_default', true)->update(['is_default' => false]);

        if ($skill) {
            $skill->forceFill(['is_default' => true])->save();
        }
    }
}
