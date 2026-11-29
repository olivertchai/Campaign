<?php

namespace Tests\Integration\Access;

use App\Controllers\CampaignsController;
use App\Controllers\LeadProfilesController;
use Tests\Integration\Controllers\ControllerTestCase;

class LeadProfilesAccessTest extends ControllerTestCase
{
    // 3.1 Rotas autenticadas não devem ser acessíveis por usuários não autenticados
    public function test_authenticated_routes_should_not_be_accessible_by_unauthenticated_users(): void
    {
        unset($_SESSION['user']);

        $protectedActions = [
            ['post', 'create', LeadProfilesController::class, ['lead_profile' => ['name' => 'Teste', 'description' => 'Desc']]],
            ['delete', 'destroy', LeadProfilesController::class, ['id' => 1]],
            ['delete', 'detachLeadProfile', CampaignsController::class, ['id' => 1, 'lead_profile_id' => 1]],
        ];

        foreach ($protectedActions as $route) {
            [$httpMethod, $action, $controller, $params] = $route;

            $output = $this->$httpMethod($action, $controller, $params);

            $this->assertStringContainsString(
                'Location: /login',
                $output,
                "A action '{$action}' em '{$controller}' falhou em bloquear o acesso de visitante."
            );
        }
    }
}
