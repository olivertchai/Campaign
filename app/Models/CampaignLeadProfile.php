<?php

namespace App\Models;

use Core\Database\ActiveRecord\Model;
use Lib\Validations;

/**
 * @property int $id
 * @property int $campaign_id
 * @property int $lead_profile_id
 */
class CampaignLeadProfile extends Model
{
    protected static string $table = 'campaign_lead_profile';
    protected static array $columns = ['campaign_id', 'lead_profile_id'];

    public function validates(): void
    {
        Validations::uniqueness(['campaign_id', 'lead_profile_id'], $this);
    }
}
