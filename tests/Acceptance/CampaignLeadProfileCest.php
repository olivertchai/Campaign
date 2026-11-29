<?php

namespace Tests\Acceptance;

use App\Models\Campaign;
use App\Models\LeadProfile;
use App\Models\User;
use Tests\Support\AcceptanceTester;

class CampaignLeadProfileCest extends BaseAcceptanceCest
{
    private const SUBMIT_BUTTON = 'form button[type="submit"]';

    private function createUser(): User
    {
        $user = new User([
            'name' => 'Fulano Teste',
            'email' => 'fulano@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
            'role' => 'manager_marketing',
            'active' => true,
        ]);
        $user->save();

        return $user;
    }

    private function login(AcceptanceTester $page): void
    {
        $page->amOnPage('/login');
        $page->fillField('user[email]', 'fulano@example.com');
        $page->fillField('user[password]', '123456');
        $page->click('Entrar');
    }

    private function createCampaign(User $user, string $title): Campaign
    {
        $campaign = new Campaign([
            'title' => $title,
            'description' => 'Descricao de teste',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
            'user_id' => $user->id,
        ]);
        $campaign->save();

        return $campaign;
    }

    private function createLeadProfile(User $user, string $name, string $description = 'Descricao do perfil'): LeadProfile
    {
        $profile = new LeadProfile([
            'name' => $name,
            'description' => $description,
            'user_id' => $user->id,
        ]);
        $profile->save();

        return $profile;
    }

    private function setValue(AcceptanceTester $page, string $field, string $value): void
    {
        $page->executeJS("document.querySelector('[name=\"{$field}\"]').value = '{$value}';");
    }

    // 1.1 Registro da relação & 1.2 Visualização da relação
    public function tryToRegisterAndViewLeadProfileRelationInCampaign(AcceptanceTester $page): void
    {
        $user = $this->createUser();
        $this->createLeadProfile($user, 'Decisores B2B', 'Diretores e gerentes');
        $this->login($page);

        $page->amOnPage('/pages/campaign/new');
        $page->fillField('campaign[title]', 'Campanha Enterprise');
        $page->fillField('campaign[description]', 'Foco em contas corporativas');
        $this->setValue($page, 'campaign[start_date]', '2026-12-01');
        $this->setValue($page, 'campaign[end_date]', '2026-12-25');

        // Abre o dropdown customizado, seleciona a opção e fecha o dropdown
        $page->click('#lead_profile_dropdown_trigger');
        $page->waitForElementVisible('#lead_profile_dropdown_menu', 5);
        $page->click('#lead_profiles_options_container label');
        $page->see('Decisores B2B', '#dropdown_selected_text');
        $page->click('#lead_profile_dropdown_trigger');

        $page->click(self::SUBMIT_BUTTON);

        $page->seeCurrentUrlEquals('/campaigns');
        $page->see('Campanha registrada com sucesso!');

        /** @var Campaign $campaign */
        $campaign = Campaign::findBy(['title' => 'Campanha Enterprise']);

        // 1.2 Visualização da relação na tela de detalhes (show)
        $page->amOnPage("/campaigns/{$campaign->id}");
        $page->see('Decisores B2B');
        $page->see('Diretores e gerentes');
    }

    // 1.3 Remoção da relação (desmarcando na edição da campanha)
    public function tryToRemoveLeadProfileRelationFromCampaign(AcceptanceTester $page): void
    {
        $user = $this->createUser();
        $profile = $this->createLeadProfile($user, 'Startups SaaS', 'Founders e CTOs');
        $campaign = $this->createCampaign($user, 'Campanha Growth');
        $campaign->leadProfileSync()->sync([$profile->id]);
        $this->login($page);

        $page->amOnPage("/campaigns/{$campaign->id}/edit");
        $page->see('Startups SaaS', '#dropdown_selected_text');

        // Abre o dropdown, desmarca o perfil vinculado e fecha o dropdown
        $page->click('#lead_profile_dropdown_trigger');
        $page->waitForElementVisible('#lead_profile_dropdown_menu', 5);
        $page->click('#lead_profiles_options_container label');
        $page->see('Selecione os perfis de leads', '#dropdown_selected_text');
        $page->click('#lead_profile_dropdown_trigger');

        $page->click(self::SUBMIT_BUTTON);

        $page->seeCurrentUrlEquals('/campaigns');
        $page->see('Campanha atualizada com sucesso!');

        // Confirma que a relação foi removida, mas o perfil continua existindo no sistema
        $page->amOnPage("/campaigns/{$campaign->id}");
        $page->dontSee('Startups SaaS');
    }

    // 1.4 Teste da funcionalidade em Ajax (criação de perfil pelo modal sem recarregar)
    public function tryToCreateLeadProfileViaAjaxModal(AcceptanceTester $page): void
    {
        $this->createUser();
        $this->login($page);

        $page->amOnPage('/pages/campaign/new');
        $page->fillField('campaign[title]', 'Campanha Criada Com Perfil Ajax');

        // Abre dropdown -> abre modal -> submete via Ajax
        $page->click('#lead_profile_dropdown_trigger');
        $page->waitForElementVisible('#open_new_profile_modal', 5);
        $page->click('#open_new_profile_modal');

        $page->waitForElementVisible('#new_profile_modal', 5);
        $page->fillField('lead_profile[name]', 'Leads Inbound Ajax');
        $page->fillField('lead_profile[description]', 'Criado dinamicamente sem reload');
        $page->click('#new_profile_form button[type="submit"]');

        // Modal fecha sozinho, opção é inserida e marcada no dropdown e título digitado permanece intacto
        $page->waitForElementNotVisible('#new_profile_modal', 5);
        $page->see('Leads Inbound Ajax', '#dropdown_selected_text');
        $page->seeInField('campaign[title]', 'Campanha Criada Com Perfil Ajax');
    }
}
