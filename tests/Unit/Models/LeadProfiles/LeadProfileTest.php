<?php

namespace Tests\Unit\Models\LeadProfiles;

use App\Models\Campaign;
use App\Models\LeadProfile;
use App\Models\User;
use Tests\TestCase;

class LeadProfileTest extends TestCase
{
    private User $user;
    private LeadProfile $profile;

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

        $this->profile = new LeadProfile([
            'name' => 'Perfil B2B',
            'description' => 'Empresas de tecnologia',
            'user_id' => $this->user->id,
        ]);
        $this->profile->save();
    }

    public function test_should_create_new_lead_profile(): void
    {
        $this->assertCount(1, LeadProfile::all());
    }

    public function test_errors_should_return_errors_when_fields_are_empty(): void
    {
        $profile = new LeadProfile();

        $this->assertFalse($profile->isValid());
        $this->assertFalse($profile->save());
        $this->assertTrue($profile->hasErrors());

        $this->assertEquals('não pode ser vazio!', $profile->errors('name'));
        $this->assertEquals('não pode ser vazio!', $profile->errors('description'));
    }

    public function test_user_should_return_the_owner(): void
    {
        $this->assertEquals($this->user->id, $this->profile->user->id);
    }

    public function test_user_lead_profiles_should_return_the_profiles(): void
    {
        $this->assertCount(1, $this->user->lead_profiles);
    }

    public function test_has_campaigns_should_return_true_only_when_attached(): void
    {
        $this->assertFalse($this->profile->hasCampaigns());

        $campaign = new Campaign([
            'title' => 'Campanha Teste',
            'description' => 'Descricao',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
            'user_id' => $this->user->id,
        ]);
        $campaign->save();
        $campaign->leadProfileSync()->sync([$this->profile->id]);

        $this->assertTrue($this->profile->hasCampaigns());
    }
}
