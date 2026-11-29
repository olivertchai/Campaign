<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignLeadProfile;
use App\Models\LeadProfile;

class CampaignLeadProfileSync
{
    public function __construct(
        private Campaign $campaign
    ) {
    }

    /**
     * @param array<int, int|string> $selectedIds
     */
    public function sync(array $selectedIds): void
    {
        $selectedIds = array_map('intval', $selectedIds);

        // Remove vínculos existentes da campanha
        $currentLinks = CampaignLeadProfile::where(['campaign_id' => $this->campaign->id]);
        foreach ($currentLinks as $link) {
            $link->destroy();
        }

        // Recria apenas os perfis válidos pertencentes ao dono da campanha
        foreach (array_unique($selectedIds) as $profileId) {
            $profile = LeadProfile::findBy([
                'id' => $profileId,
                'user_id' => $this->campaign->user_id,
            ]);

            if ($profile !== null) {
                $pivot = new CampaignLeadProfile([
                    'campaign_id' => $this->campaign->id,
                    'lead_profile_id' => $profile->id,
                ]);
                $pivot->save();
            }
        }
    }

    public function detach(int $leadProfileId): bool
    {
        $pdo = Database::getDatabaseConn();
        $stmt = $pdo->prepare(
            'DELETE FROM campaign_lead_profile
             WHERE campaign_id = :campaign_id AND lead_profile_id = :lead_profile_id'
        );
        $stmt->bindValue(':campaign_id', (int) $this->campaign->id, PDO::PARAM_INT);
        $stmt->bindValue(':lead_profile_id', $leadProfileId, PDO::PARAM_INT);

        return $stmt->execute() && $stmt->rowCount() > 0;
    }
}
