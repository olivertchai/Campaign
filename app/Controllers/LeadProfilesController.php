<?php

namespace App\Controllers;

use Core\Http\Controllers\Controller;
use Core\Http\Request;
use Lib\FlashMessage;

class LeadProfilesController extends Controller
{
    public function create(Request $request): void
    {
        $params = $request->getParams();
        /** @var \App\Models\LeadProfile $lead_profile */
        $lead_profile = $this->current_user->leadProfiles()->new($params['lead_profile'] ?? []);

        if ($lead_profile->save()) {
            $this->renderJson('lead_profile/create', compact('lead_profile'));
        } else {
            $errors = $lead_profile->getErrors();
            $this->renderJson('lead_profile/errors', compact('errors'));
        }
    }

    public function destroy(Request $request): void
    {
        $id = (int) $request->getParam('id');
        /** @var \App\Models\LeadProfile|null $leadProfile */
        $leadProfile = $this->current_user->leadProfiles()->findById($id);

        if ($leadProfile->destroy()) {
            if ($request->acceptJson()) {
                header('Content-Type: application/json');
                echo json_encode(['deleted' => true]);
                return;
            }
            FlashMessage::success('Perfil de lead excluído com sucesso!');
        } else {
            if ($request->acceptJson()) {
                http_response_code(422);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Não foi possível excluir o perfil de lead.']);
                return;
            }
            FlashMessage::danger('Não foi possível excluir o perfil de lead.');
        }

        $this->redirectBack();
    }
}
