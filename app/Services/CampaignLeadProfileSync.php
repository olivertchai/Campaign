<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\LeadProfile;
use Core\Database\Database;
use PDO;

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
        $pdo = Database::getDatabaseConn();

        $deleteStmt = $pdo->prepare('DELETE FROM campaign_lead_profile WHERE campaign_id = :campaign_id');
        $deleteStmt->bindValue(':campaign_id', (int) $this->campaign->id, PDO::PARAM_INT);
        $deleteStmt->execute();

        $selectedIds = array_unique(array_map('intval', $selectedIds));

        $insertStmt = $pdo->prepare(
            'INSERT INTO campaign_lead_profile (campaign_id, lead_profile_id)
             VALUES (:campaign_id, :lead_profile_id)
             ON CONFLICT (campaign_id, lead_profile_id) DO NOTHING'
        );

        foreach ($selectedIds as $profileId) {
            $profile = LeadProfile::findBy([
                'id' => $profileId,
                'user_id' => $this->campaign->user_id,
            ]);

            if ($profile !== null) {
                $insertStmt->bindValue(':campaign_id', (int) $this->campaign->id, PDO::PARAM_INT);
                $insertStmt->bindValue(':lead_profile_id', (int) $profile->id, PDO::PARAM_INT);
                $insertStmt->execute();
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
