<?php

namespace App\Models;

use Core\Database\ActiveRecord\BelongsTo;
use Core\Database\ActiveRecord\BelongsToMany;
use Core\Database\ActiveRecord\Model;
use Lib\Validations;

/**
 * @property int $id
 * @property string $name
 * @property string $description
 * @property int $user_id
 * @property User $user
 * @property array<int, Campaign> $campaigns
 */
class LeadProfile extends Model
{
    protected static string $table = 'lead_profiles';

    /** @var array<int, string> */
    protected static array $columns = ['name', 'description', 'user_id'];

    public function validates(): void
    {
        Validations::notEmpty('name', $this);
        Validations::notEmpty('description', $this);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function campaigns(): BelongsToMany
    {
        return $this->BelongsToMany(Campaign::class, 'campaign_lead_profile', 'lead_profile_id', 'campaign_id');
    }

    /**
     * @return array{id: int, name: string, description: string}
     */
    public function toArray(): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'description' => (string) $this->description,
        ];
    }
}
