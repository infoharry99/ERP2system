<?php

namespace Tests\Feature;

use App\Models\ShipmentLead\Email;
use App\Models\ShipmentLead\EmailAccount;
use App\Models\ShipmentLead\Lead;
use App\Models\ShipmentLead\WorkflowTab;
use App\Models\ShipmentLead\WorkflowTabKeyword;
use App\Models\User;
use App\Services\Lead\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_eleven_workflow_tabs_and_default_keywords_are_seeded(): void
    {
        $tabs = WorkflowTab::getSidebarTabs();
        $this->assertCount(11, $tabs);

        $expectedSlugs = [
            'client_rfq',
            'supplier_rfq',
            'supplier_quotation',
            'quotation_to_client',
            'client_order',
            'client_order_confirmation',
            'supplier_order',
            'supplier_order_confirmation',
            'supplier_payments',
            'shipment',
            'client_payments',
        ];

        $this->assertSame($expectedSlugs, $tabs->pluck('slug')->all());
    }

    public function test_sidebar_shows_new_11_tabs_and_removes_old_5_tabs(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('shipment-leads.leads.index'));
        $response->assertStatus(200);
        $response->assertSee('Client RFQ');
        $response->assertSee('Supplier RFQ');
        $response->assertSee('Client Payments');
        $response->assertDontSee('1. RFQs');
        $response->assertDontSee('2. Quotation Sharing');
        $response->assertDontSee('5. Order Updates');
    }

    public function test_tab_filters_leads_by_subject_words_and_phrases_and_handles_po_word_boundary(): void
    {
        $user = User::factory()->create();

        $account = EmailAccount::create([
            'name' => 'Main',
            'email' => 'sales@pearlcon.com',
            'imap_host' => 'outlook.office365.com',
            'imap_port' => 993,
            'imap_encryption' => 'ssl',
            'imap_username' => 'sales@pearlcon.com',
            'imap_password' => 'secret',
            'inbox_folder' => 'INBOX',
            'sent_folder' => 'Sent',
            'status' => 'active',
        ]);

        Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Buyer A',
            'customer_email' => 'buyera@example.com',
            'email_subject' => 'Request for quote - Valves',
            'received_date' => now(),
            'lead_status' => 'rfq',
            'reply_status' => 'not_replied',
        ]);

        Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Buyer B',
            'customer_email' => 'buyerb@example.com',
            'email_subject' => 'Proposal for Pump Spares',
            'received_date' => now(),
            'lead_status' => 'quotation_sharing',
            'reply_status' => 'not_replied',
        ]);

        Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Buyer C',
            'customer_email' => 'buyerc@example.com',
            'email_subject' => 'PO #998877 from Client',
            'received_date' => now(),
            'lead_status' => 'order_confirmation',
            'reply_status' => 'not_replied',
        ]);

        Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Logistics D',
            'customer_email' => 'logistics@example.com',
            'email_subject' => 'Packing List & Commercial invoice attached',
            'received_date' => now(),
            'lead_status' => 'order_updates',
            'reply_status' => 'not_replied',
        ]);

        // Client RFQ tab shows Request for quote
        $rfqResp = $this->actingAs($user)->get(route('shipment-leads.leads.index', ['tab' => 'client_rfq']));
        $rfqResp->assertStatus(200);
        $rfqResp->assertSee('Request for quote - Valves');
        $rfqResp->assertDontSee('PO #998877 from Client');
        $rfqResp->assertDontSee('Packing List');

        // Client Order tab matches "PO #998877" but NOT "Proposal"
        $poResp = $this->actingAs($user)->get(route('shipment-leads.leads.index', ['tab' => 'client_order']));
        $poResp->assertStatus(200);
        $poResp->assertSee('PO #998877 from Client');
        $poResp->assertDontSee('Proposal for Pump Spares');

        // Shipment tab matches Packing List / Commercial invoice
        $shipResp = $this->actingAs($user)->get(route('shipment-leads.leads.index', ['tab' => 'shipment']));
        $shipResp->assertStatus(200);
        $shipResp->assertSee('Packing List');
        $shipResp->assertDontSee('Request for quote - Valves');
    }

    public function test_user_can_add_toggle_and_delete_keyword_in_tab_and_scan_existing_emails(): void
    {
        $user = User::factory()->create();
        $tab = WorkflowTab::where('slug', 'client_payments')->firstOrFail();

        $account = EmailAccount::create([
            'name' => 'Main',
            'email' => 'sales@pearlcon.com',
            'imap_host' => 'outlook.office365.com',
            'imap_port' => 993,
            'imap_encryption' => 'ssl',
            'imap_username' => 'sales@pearlcon.com',
            'imap_password' => 'secret',
            'inbox_folder' => 'INBOX',
            'sent_folder' => 'Sent',
            'status' => 'active',
        ]);

        // Existing synced email that wasn't imported yet
        Email::create([
            'email_account_id' => $account->id,
            'message_id' => 'msg-remittance-1',
            'direction' => 'incoming',
            'from_name' => 'Accounts Client',
            'from_email' => 'accounts@clientcorp.com',
            'to_email' => 'sales@pearlcon.com',
            'subject' => 'Remittance Advice for Inv #402',
            'body_text' => 'Please find remittance advice.',
            'received_at' => now(),
        ]);

        // Add new phrase "Remittance Advice" to Client Payments tab
        $addResp = $this->actingAs($user)->post(
            route('shipment-leads.workflow-tabs.keywords.store', $tab->id),
            ['keyword' => 'Remittance Advice']
        );
        $addResp->assertRedirect(route('shipment-leads.leads.index', ['tab' => 'client_payments']));

        $kw = WorkflowTabKeyword::where('workflow_tab_id', $tab->id)
            ->where('keyword', 'Remittance Advice')
            ->firstOrFail();

        // Confirm it scanned & imported the existing email as a Lead and shows in Client Payments tab
        $tabResp = $this->actingAs($user)->get(route('shipment-leads.leads.index', ['tab' => 'client_payments']));
        $tabResp->assertSee('Remittance Advice for Inv #402');

        // Toggle pause
        $this->actingAs($user)->patch(route('shipment-leads.workflow-tabs.keywords.toggle', $kw->id));
        $this->assertFalse($kw->fresh()->is_active);

        // Delete
        $this->actingAs($user)->delete(route('shipment-leads.workflow-tabs.keywords.destroy', $kw->id));
        $this->assertNull(WorkflowTabKeyword::find($kw->id));
    }
}
