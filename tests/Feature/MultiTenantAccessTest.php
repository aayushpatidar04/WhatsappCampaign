<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignTemplate;
use App\Models\WhatsappAccount;
use App\Models\User;
use App\Services\EncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenantAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function createUser(string $role = 'user'): User
    {
        return User::create([
            'name' => 'Test ' . ucfirst($role),
            'email' => $role . '.' . uniqid() . '@example.com',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    protected function createAccount(User $user, string $phoneNumberId): WhatsappAccount
    {
        return WhatsappAccount::create([
            'user_id' => $user->id,
            'name' => 'Account ' . $phoneNumberId,
            'phone_number_id' => $phoneNumberId,
            'access_token_encrypted' => EncryptionService::encrypt('test-token'),
            'is_active' => true,
        ]);
    }

    protected function createCampaign(WhatsappAccount $account, string $name): Campaign
    {
        $template = CampaignTemplate::create([
            'whatsapp_account_id' => $account->id,
            'name' => 'Template ' . $account->phone_number_id,
            'language_code' => 'en_IN',
            'header_type' => 'none',
            'body_variables' => [],
            'button_variables' => [],
        ]);

        return Campaign::create([
            'whatsapp_account_id' => $account->id,
            'campaign_template_id' => $template->id,
            'template_name' => 'Template',
            'language_code' => 'en_IN',
            'name' => $name,
            'status' => 'draft',
        ]);
    }

    public function test_super_admin_can_access_user_management(): void
    {
        $admin = $this->createUser('super_admin');

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertStatus(200);
    }

    public function test_regular_user_cannot_access_user_management(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->get(route('admin.users.index'));

        $response->assertStatus(403);
    }

    public function test_super_admin_sees_all_campaigns(): void
    {
        $admin = $this->createUser('super_admin');
        $userA = $this->createUser();
        $userB = $this->createUser();

        $this->createCampaign($this->createAccount($userA, 'PN_A'), 'Campaign A');
        $this->createCampaign($this->createAccount($userB, 'PN_B'), 'Campaign B');

        $response = $this->actingAs($admin)->get(route('campaigns.index'));

        $response->assertStatus(200);
        $response->assertSee('Campaign A');
        $response->assertSee('Campaign B');
    }

    public function test_user_sees_only_own_campaigns(): void
    {
        $userA = $this->createUser();
        $userB = $this->createUser();

        $this->createCampaign($this->createAccount($userA, 'PN_A'), 'Campaign A');
        $this->createCampaign($this->createAccount($userB, 'PN_B'), 'Campaign B');

        $response = $this->actingAs($userA)->get(route('campaigns.index'));

        $response->assertStatus(200);
        $response->assertSee('Campaign A');
        $response->assertDontSee('Campaign B');
    }

    public function test_user_cannot_view_another_users_campaign(): void
    {
        $userA = $this->createUser();
        $userB = $this->createUser();
        $campaignB = $this->createCampaign($this->createAccount($userB, 'PN_B'), 'Campaign B');

        $response = $this->actingAs($userA)->get(route('campaigns.show', $campaignB));

        $response->assertStatus(404);
    }

    public function test_user_cannot_export_another_users_campaign(): void
    {
        $userA = $this->createUser();
        $userB = $this->createUser();
        $campaignB = $this->createCampaign($this->createAccount($userB, 'PN_B'), 'Campaign B');

        $response = $this->actingAs($userA)->get(route('campaigns.export.csv', $campaignB));

        $response->assertStatus(404);
    }

    public function test_user_cannot_create_campaign_with_another_users_account(): void
    {
        $userA = $this->createUser();
        $userB = $this->createUser();
        $accountB = $this->createAccount($userB, 'PN_B');

        $response = $this->actingAs($userA)->post(route('campaigns.store'), [
            'name' => 'Hacked Campaign',
            'whatsapp_account_id' => $accountB->id,
            'country_code' => '91',
            'numbers_input' => '919999999999',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('error');
    }

    public function test_exports_with_empty_campaign_do_not_fail_with_division_by_zero(): void
    {
        $user = $this->createUser();
        $campaign = $this->createCampaign($this->createAccount($user, 'PN_X'), 'Empty Campaign');

        $csv = $this->actingAs($user)->get(route('campaigns.export.csv', $campaign));
        $csv->assertStatus(200);

        $json = $this->actingAs($user)->get(route('campaigns.export.json', $campaign));
        $json->assertStatus(200);
        $json->assertJsonPath('summary.delivery_rate', 0);
        $json->assertJsonPath('summary.read_rate', 0);
        $json->assertJsonPath('summary.success_rate', 0);
    }
}