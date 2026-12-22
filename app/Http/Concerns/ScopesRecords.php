<?php

namespace App\Http\Concerns;

use App\Models\Campaign;
use App\Models\CampaignTemplate;
use App\Models\WhatsappAccount;

trait ScopesRecords
{
    protected function visibleAccount(WhatsappAccount $account): WhatsappAccount
    {
        $user = auth()->user();
        $query = $user?->isSuperAdmin() ? WhatsappAccount::query() : WhatsappAccount::forUser($user);

        return $query->findOrFail($account->id);
    }

    protected function visibleTemplate(CampaignTemplate $template): CampaignTemplate
    {
        $user = auth()->user();
        $query = $user?->isSuperAdmin() ? CampaignTemplate::query() : CampaignTemplate::forUser($user);

        return $query->findOrFail($template->id);
    }

    protected function visibleCampaign(Campaign $campaign): Campaign
    {
        $user = auth()->user();
        $query = $user?->isSuperAdmin() ? Campaign::query() : Campaign::forUser($user);

        return $query->findOrFail($campaign->id);
    }
}