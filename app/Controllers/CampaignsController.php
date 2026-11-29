<?php

namespace App\Controllers;

use Core\Http\Controllers\Controller;
use Core\Http\Request;
use Lib\FlashMessage;

class CampaignsController extends Controller
{
    protected string $layout = 'application';

    public function index(Request $request): void
    {
        $paginator = $this->current_user->campaigns()->paginate(page: $request->getParam('page', 1));
        $campaigns = $paginator->registers();

        $title = 'Campanhas de Marketing';

        if ($request->acceptJson()) {
            $this->renderJson('campaign/index', compact('paginator', 'campaigns', 'title'));
        } else {
            $this->render('campaign/index', compact('paginator', 'campaigns', 'title'));
        }
    }

    public function show(Request $request): void
    {
        $params = $request->getParams();

        $campaign = $this->current_user->campaigns()->findById($params['id']);

        $title = "Visualização da Campanha #{$campaign->id}";
        $this->render('campaign/show', compact('campaign', 'title'));
    }

    public function new(): void
    {
        $campaign = $this->current_user->campaigns()->new();
        $leadProfiles = $this->current_user->leadProfiles()->get();
        $selectedProfileIds = [];

        $title = 'Nova Campanha';
        $this->render('campaign/new', compact('campaign', 'leadProfiles', 'selectedProfileIds', 'title'));
    }   

    public function create(Request $request): void
    {
        $params = $request->getParams();

        /** @var array<int, int|string> $selectedProfileIds */
        $selectedProfileIds = $params['lead_profile_ids'] ?? [];

        /** @var \App\Models\Campaign $campaign */
        $campaign = $this->current_user->campaigns()->new($params['campaign']);
        $campaign->campaign_image = $_FILES['campaign_image'] ?? null;

        if ($campaign->save()) {
            $campaign->image()->update($_FILES['campaign_image'] ?? []);

            $campaign->leadProfileSync()->sync($selectedProfileIds);

            FlashMessage::success('Campanha registrada com sucesso!');
            $this->redirectTo(route('campaigns.index'));
        } else {
            FlashMessage::danger('Existem dados incorretos! Por favor, verifique!');
            $leadProfiles = $this->current_user->leadProfiles()->get();
            $title = 'Nova Campanha';
            $this->render('campaign/new', compact('campaign', 'leadProfiles', 'selectedProfileIds', 'title'));
        }
    }

    public function edit(Request $request): void
    {
        $params = $request->getParams();
        /** @var \App\Models\Campaign|null $campaign */
        $campaign = $this->current_user->campaigns()->findById($params['id']);

        if (!$campaign) {
            $this->redirectTo(route('campaigns.index'));
        }

        $leadProfiles = $this->current_user->leadProfiles()->get();
        $selectedProfileIds = array_map(
            fn (LeadProfile $profile) => (int) $profile->id,
            $campaign->lead_profiles
        );

        $title = "Editar Campanha #{$campaign->id}";
        $this->render('campaign/edit', compact('campaign', 'leadProfiles', 'selectedProfileIds', 'title'));
    }

    public function update(Request $request): void
    {
        $id = $request->getParam('id');
        $params = $request->getParam('campaign');

        /** @var array<int, int|string> $selectedProfileIds */
        $selectedProfileIds = $request->getParam('lead_profile_ids') ?? [];

        /** @var \App\Models\Campaign $campaign */
        $campaign = $this->current_user->campaigns()->findById($id);
        $campaign->title       = $params['title'];
        $campaign->description = $params['description'];
        $campaign->start_date  = $params['start_date'];
        $campaign->end_date    = $params['end_date'];
        $campaign->campaign_image = $_FILES['campaign_image'] ?? null;

        if ($campaign->save()) {
            $campaign->image()->update($_FILES['campaign_image'] ?? []);
            $campaign->leadProfileSync()->sync($selectedProfileIds);

            FlashMessage::success('Campanha atualizada com sucesso!');
            $this->redirectTo(route('campaigns.index'));
        } else {
            FlashMessage::danger('Existem dados incorretos! Por favor, verifique!');
            $leadProfiles = $this->current_user->leadProfiles()->get();
            $title = "Editar Campanha #{$campaign->id}";
            $this->render('campaign/edit', compact('campaign', 'leadProfiles', 'selectedProfileIds', 'title'));
        }
    }

    public function destroy(Request $request): void
    {
        $params = $request->getParams();

        /** @var \App\Models\Campaign|null $campaign */
        $campaign = $this->current_user->campaigns()->findById($params['id']);

        if ($campaign && $campaign->destroy()) {
            $campaign->image()->destroy();
            FlashMessage::success('Campanha removida com sucesso!');
        } else {
            FlashMessage::danger('Não foi possível remover a campanha!');
        }

        $this->redirectTo(route('campaigns.index'));
    }

    public function pause(Request $request): void
    {
        /** @var \App\Models\Campaign|null $campaign */
        $campaign = $this->current_user->campaigns()->findById((int) $request->getParam('id'));

        if (!$campaign) {
            FlashMessage::danger('Campanha não encontrada!');
            $this->redirectTo(route('campaigns.index'));
            return;
        }

        $nextStateString = $campaign->isPaused() ? 'false' : 'true';

        if ($campaign->update(['paused' => $nextStateString])) {
            $message = ($nextStateString === 'true') ? 'Campanha pausada com sucesso!' : 'Campanha ativada com sucesso!';
            FlashMessage::success($message);
        } else {
            FlashMessage::danger('Não foi possível alterar o estado da campanha!');
        }

        $this->redirectBack();
    }
}
