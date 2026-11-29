<?php

namespace Tests\Unit\Services;

use App\Models\Campaign;
use App\Models\LeadProfile;
use App\Models\User;
use Tests\TestCase;

class CampaignLeadProfileSyncTest extends TestCase
{
    private User $user;
    private Campaign $campaign;
    private LeadProfile $profile1;
    private LeadProfile $profile2;

    public function setUp(): void
    {
        parent::setUp();

        $this->user = new User([
            'name' => 'User 1',
            'email' => 'fulano@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
            'role' => 'manager_marketing',
            'active' => true,
        ]);
        $this->user->save();

        $this->campaign = new Campaign([
            'title' => 'Campanha Sync',
            'description' => 'Descricao',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
            'user_id' => $this->user->id,
        ]);
        $this->campaign->save();

        $this->profile1 = new LeadProfile([
            'name' => 'Perfil 1',
            'description' => 'Descricao 1',
            'user_id' => $this->user->id,
        ]);
        $this->profile1->save();

        $this->profile2 = new LeadProfile([
            'name' => 'Perfil 2',
            'description' => 'Descricao 2',
            'user_id' => $this->user->id,
        ]);
        $this->profile2->save();
    }

    public function test_sync_should_attach_and_replace_lead_profiles(): void
    {
        $this->campaign->leadProfileSync()->sync([$this->profile1->id, $this->profile2->id]);
        $this->assertCount(2, $this->campaign->lead_profiles);

        // Ao sincronizar apenas com profile2, remove profile1 da relação
        $this->campaign->leadProfileSync()->sync([$this->profile2->id]);
        $this->assertCount(1, $this->campaign->lead_profiles);
        $this->assertEquals($this->profile2->id, $this->campaign->lead_profiles[0]->id);
    }

    public function test_detach_should_remove_specific_relation(): void
    {
        $this->campaign->leadProfileSync()->sync([$this->profile1->id, $this->profile2->id]);

        $removed = $this->campaign->leadProfileSync()->detach((int) $this->profile1->id);

        $this->assertTrue($removed);
        $this->assertCount(1, $this->campaign->lead_profiles);
        $this->assertEquals($this->profile2->id, $this->campaign->lead_profiles[0]->id);
    }

    public function test_sync_should_ignore_profiles_from_other_users(): void
    {
        $otherUser = new User([
            'name' => 'Outro Usuario',
            'email' => 'outro@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
            'role' => 'manager_marketing',
            'active' => true,
        ]);
        $otherUser->save();

        $foreignProfile = new LeadProfile([
            'name' => 'Perfil Alheio',
            'description' => 'Nao pertence ao dono da campanha',
            'user_id' => $otherUser->id,
        ]);
        $foreignProfile->save();

        $this->campaign->leadProfileSync()->sync([$this->profile1->id, $foreignProfile->id]);

        $this->assertCount(1, $this->campaign->lead_profiles);
        $this->assertEquals($this->profile1->id, $this->campaign->lead_profiles[0]->id);
    }
}
