<?php

namespace Tests\Feature;

use App\Models\ShipmentLead\EmailAccount;
use App\Models\User;
use App\Services\Email\ImapConnectionService;
use App\Services\Email\MicrosoftOAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MicrosoftOAuthImapTest extends TestCase
{
    use RefreshDatabase;

    public function test_microsoft_oauth_service_fetches_and_caches_token(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/tenant-123/oauth2/v2.0/token' => Http::response([
                'token_type' => 'Bearer',
                'expires_in' => 3599,
                'access_token' => 'fake-xoauth2-token-abc',
            ], 200),
        ]);

        $account = new EmailAccount([
            'name' => 'M365 Sales',
            'email' => 'mubashir@pearlcon.com',
            'imap_host' => 'outlook.office365.com',
            'imap_port' => 993,
            'imap_encryption' => 'ssl',
            'auth_type' => 'microsoft_oauth',
            'imap_username' => 'mubashir@pearlcon.com',
            'oauth_tenant_id' => 'tenant-123',
            'oauth_client_id' => 'client-456',
        ]);
        $account->oauth_client_secret = 'super-secret-xyz';

        $oauth = new MicrosoftOAuthService();
        $token1 = $oauth->getAccessToken($account);
        $token2 = $oauth->getAccessToken($account);

        $this->assertSame('fake-xoauth2-token-abc', $token1);
        $this->assertSame('fake-xoauth2-token-abc', $token2);

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://login.microsoftonline.com/tenant-123/oauth2/v2.0/token'
                && $request['client_id'] === 'client-456'
                && $request['client_secret'] === 'super-secret-xyz'
                && $request['scope'] === 'https://ps.outlook.com/.default'
                && $request['grant_type'] === 'client_credentials';
        });
    }

    public function test_imap_connection_service_configures_xoauth2_client(): void
    {
        Http::fake([
            'https://login.microsoftonline.com/tenant-abc/oauth2/v2.0/token' => Http::response([
                'access_token' => 'xoauth2-bearer-token',
                'expires_in' => 3600,
            ], 200),
        ]);

        $account = new EmailAccount([
            'name' => 'M365 Account',
            'email' => 'sales@pearlcon.com',
            'imap_host' => 'outlook.office365.com',
            'imap_port' => 993,
            'imap_encryption' => 'ssl',
            'auth_type' => 'microsoft_oauth',
            'imap_username' => 'sales@pearlcon.com',
            'oauth_tenant_id' => 'tenant-abc',
            'oauth_client_id' => 'client-def',
        ]);
        $account->oauth_client_secret = 'secret-ghi';

        $service = new ImapConnectionService(new MicrosoftOAuthService());
        $client = $service->getClient($account);

        $this->assertSame('oauth', $client->authentication);
        $this->assertSame('xoauth2-bearer-token', $client->password);
        $this->assertSame('sales@pearlcon.com', $client->username);
        $this->assertSame('outlook.office365.com', $client->host);
    }

    public function test_controller_can_store_and_update_microsoft_oauth_account(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('shipment-leads.accounts.store'), [
            'name' => 'Pearlcon M365',
            'email' => 'mubashir@pearlcon.com',
            'imap_host' => 'outlook.office365.com',
            'imap_port' => 993,
            'imap_encryption' => 'ssl',
            'auth_type' => 'microsoft_oauth',
            'imap_username' => 'mubashir@pearlcon.com',
            'oauth_tenant_id' => 'tenant-001',
            'oauth_client_id' => 'client-002',
            'oauth_client_secret' => 'secret-003',
            'inbox_folder' => 'INBOX',
            'sent_folder' => 'Sent',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('shipment-leads.accounts.index'));

        $account = EmailAccount::where('email', 'mubashir@pearlcon.com')->firstOrFail();
        $this->assertTrue($account->isMicrosoftOAuth());
        $this->assertSame('tenant-001', $account->oauth_tenant_id);
        $this->assertSame('client-002', $account->oauth_client_id);
        $this->assertSame('secret-003', $account->decrypted_client_secret);

        // Update without re-entering secret should preserve existing secret
        $updateResponse = $this->actingAs($user)->put(route('shipment-leads.accounts.update', $account->id), [
            'name' => 'Pearlcon M365 Updated',
            'email' => 'mubashir@pearlcon.com',
            'imap_host' => 'outlook.office365.com',
            'imap_port' => 993,
            'imap_encryption' => 'ssl',
            'auth_type' => 'microsoft_oauth',
            'imap_username' => 'mubashir@pearlcon.com',
            'oauth_tenant_id' => 'tenant-001',
            'oauth_client_id' => 'client-002',
            'oauth_client_secret' => '',
            'inbox_folder' => 'INBOX',
            'sent_folder' => 'Sent',
            'status' => 'active',
        ]);

        $updateResponse->assertRedirect(route('shipment-leads.accounts.index'));
        $account->refresh();
        $this->assertSame('Pearlcon M365 Updated', $account->name);
        $this->assertSame('secret-003', $account->decrypted_client_secret);
    }
}
