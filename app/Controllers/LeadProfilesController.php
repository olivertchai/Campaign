<?php

namespace App\Controllers;

use Core\Http\Controllers\Controller;
use Core\Http\Request;

class LeadProfilesController extends Controller
{
    protected string $layout = 'application';

    public function create(Request $request): void
    {
        $params = $request->getParams();

        /** @var \App\Models\LeadProfile $profile */
        $profile = $this->current_user->leadProfiles()->new($params['lead_profile'] ?? []);

        if ($profile->save()) {
            $this->renderJson('lead_profile/create', ['lead_profile' => $profile]);
        } else {
            $this->renderJson('lead_profile/errors', ['errors' => $profile->getErrorsIndex()]);
        }
    }
}
