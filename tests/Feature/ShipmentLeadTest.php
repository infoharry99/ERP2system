<?php

namespace Tests\Feature;

use App\Models\ShipmentLead\Email;
use App\Models\ShipmentLead\EmailAccount;
use App\Models\ShipmentLead\ExcludedDomain;
use App\Models\ShipmentLead\ExcludedKeyword;
use App\Models\ShipmentLead\Lead;
use App\Models\ShipmentLead\VendorQuote;
use App\Models\User;
use App\Services\Email\ReplyDetectionService;
use App\Services\Lead\LeadService;
use App\Services\Lead\ShipmentExtractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentLeadTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_bi_manager_extraction_parses_all_five_sample_rfq_emails(): void
    {
        $extractor = new ShipmentExtractionService();

        // Sample 1: Terminal Box Assembly (Insha Mattu / KARL SCHUPP AG)
        $email1 = "Greetings,\n" .
            "We are in receipt of an enquiry from one of our valued clients.\n" .
            "Please send us your best prices and include the following in your quotation: lead time, delivery cost to UK, manufacturer name, part numbers, (estimated shipping weight & dimensions if possible) and your payment terms and conditions.\n" .
            "Please provide your offer before the closing date: 02.10.2026.\n" .
            "Kindly refer to below table regarding the description and specification of requirement.\n" .
            "Line item\nDescription\nQuantity\n1\n;:\nBOX, ELECTRICAL ASSEMBLE ,\nTYPE: IEC TERMINAL;\nFRAME SIZE: 132X180 MM;\n" .
            "CONSIST OF :\n01-TERMINAL BOX PART NUMBER :GK-138-054-000,\n02-TERMINAL BOX COVER PART NUMBER : GKD138-054-000 ,\n" .
            "FULL ASSEMBLE PN:GK-138-054-000+GKD138-054-000;\nOEM: KARL SCHUPP AG ;\n2 piece\n" .
            "Please find attached the datasheet for your reference.\n" .
            "Kind regards,\nInsha Mattu\nProcurement Engineer\nPearlcon Business Services Ltd";

        $res1 = $extractor->extract('RFQ // IEC Terminal Box Assembly', $email1, 'Insha Mattu', 'insha@pearlcon.com');
        $this->assertEquals(Lead::STAGE_RFQ, $res1['stage']);
        $this->assertEquals('02.10.2026', $res1['closing_date']);
        $this->assertStringContainsString('KARL SCHUPP AG', $res1['manufacturer']);
        $this->assertStringContainsString('GK-138-054-000', $res1['part_number']);
        $this->assertCount(1, $res1['line_items']);
        $this->assertEquals('2', $res1['line_items'][0]['quantity']);
        $this->assertEquals('UK', $res1['delivery_location']);
        $this->assertStringContainsString('Pearlcon Business Services Ltd', $res1['company_name']);

        // Sample 2: 8-Item Phoenix Terminal Blocks (Furjana Priya / PHOENIX)
        $email2 = "Dear Commercial Team,\n" .
            "We are in receipt of an enquiry from one of our valued clients.\n" .
            "Please send us your best prices and include the following in your quotation: lead time, delivery cost to UK, manufacturer name, part numbers, estimated packed weight and dimensions if possible and your payment terms and conditions.\n" .
            "Please provide your offer by the closing date: 12.11.2026.\n" .
            "Line item\nDescription\nQuantity\n" .
            "1\nBLOCK, TERMINALCLIPFIX 35-5\nPART NUMBER : 3022276\nMANUFACTURE : PHOENIX\n100 Piece\n" .
            "2\nBLOCK, TERMINALPT 1,5/S-QUATTRO RD\nPART NUMBER : 3208200\nMANUFACTURE : PHOENIX\n100 Piece\n" .
            "3\nBLOCK, TERMINALPT 1,5/S-QUATTRO BU\nPART NUMBER : 3208208\nMANUFACTURE : PHOENIX\n100 Piece\n" .
            "4\nBLOCK, TERMINALPT 2,5-PE\nPART NUMBER : 3209536\nMANUFACTURE : PHOENIX\n100 Piece\n" .
            "5\nBLOCK, TERMINALPT 2,5-QUATTRO\nPART NUMBER : 3209578\nMANUFACTURE : PHOENIX\n100 Piece\n" .
            "6\nBLOCK, TERMINALPT 2,5-QUATTRO BU\nPART NUMBER : 3209581\nMANUFACTURE : PHOENIX\n100 Piece\n" .
            "7\nBLOCK, TERMINALPT 2,5-QUATTRO-PE\nPART NUMBER : 3209594\nMANUFACTURE : PHOENIX\n50 Piece\n" .
            "8\nBLOCK, TERMINALPT 2,5-QUATTRO-MT\nPART NUMBER : 3210172\nMANUFACTURE : PHOENIX\n100 Piece\n" .
            "Kind regards,\nFurjana Priya\nProcurement Specialist\nPearlcon Business Services Ltd";

        $res2 = $extractor->extract('RFQ-2026-PHX // Phoenix Terminal Blocks', $email2, 'Furjana Priya', 'furjana@pearlcon.com');
        $this->assertEquals(Lead::STAGE_RFQ, $res2['stage']);
        $this->assertEquals('12.11.2026', $res2['closing_date']);
        $this->assertEquals('electrical', $res2['shipment_type']);
        $this->assertCount(8, $res2['line_items']);
        $this->assertEquals(8, $res2['line_items_count']);
        $this->assertStringContainsString('PHOENIX', $res2['manufacturer']);
        $this->assertStringContainsString('3022276', $res2['part_number']);

        // Sample 3: Bearing Sleeve (Abrar Malik / FSG-WORTHINGTON S.R.L.)
        $email3 = "Good day,\n" .
            "We are in receipt of an enquiry from one of our valued clients.\n" .
            "Please send us your best prices and include the following in your quotation: lead time, delivery costs, Manufacturer name, part numbers.\n" .
            "Please send us your quote by the deadline: 09.11.2026\n" .
            "ITEM\nDESCRIPTION\nQUANTITY\n1\nBEARING, SLEEVE;TYPE: INTERMEDIATE\nSUPPL PART NO: 4229301900\nSUPPL: FSG-WORTHINGTON S.R.L.\nFFT: FOR CENTRIFUGAL PUMP\n1 EA\n" .
            "Warm regards,\nAbrar Malik\nPearlcon Business Services Ltd";

        $res3 = $extractor->extract('RFQ // Sleeve Bearing for Centrifugal Pump', $email3, 'Abrar Malik', 'abrar@pearlcon.com');
        $this->assertEquals('09.11.2026', $res3['closing_date']);
        $this->assertEquals('mechanical', $res3['shipment_type']);
        $this->assertStringContainsString('FSG-WORTHINGTON', $res3['manufacturer']);
        $this->assertStringContainsString('4229301900', $res3['part_number']);
        $this->assertCount(1, $res3['line_items']);
        $this->assertEquals('EA', $res3['line_items'][0]['uom']);

        // Sample 4: Weather Proof Manual Call Point with embedded equipment PO spec -> must remain RFQ!
        $email4 = "Greetings,\n" .
            "We are in receipt of an enquiry from one of our valued clients.\n" .
            "Please send us your best prices and include the following in your quotation: lead time, delivery cost to UK, manufacturer name, part numbers.\n" .
            "Please provide your offer before the closing date: 05.11.2026.\n" .
            "Line item\nDescription\nQuantity\n1\nWeather Proof Manual Call Point\nManufacturer: COOPER CROUSE-HINDS, LLC\nMfr Part #: BGUW4C6C14DSB6RZ\n" .
            "PO: C9FP-7-0061-01-HHI\nPROJECT: CLEAN FUELS PROJECT AT MAB\n10 EA\n" .
            "Warm regards,\nAbrar Malik";

        $res4 = $extractor->extract('RFQ // Fire Alarm Manual Call Points', $email4, 'Abrar Malik', 'abrar@pearlcon.com');
        $this->assertEquals(Lead::STAGE_RFQ, $res4['stage']);
        $this->assertEquals('safety_fire', $res4['shipment_type']);
        $this->assertEquals('05.11.2026', $res4['closing_date']);
        $this->assertStringContainsString('CLEAN FUELS PROJECT AT MAB', $res4['project_name']);
        $this->assertStringContainsString('BGUW4C6C14DSB6RZ', $res4['part_number']);

        // Sample 5: ABB Circuit Breaker + Incoterms + Mandatory requirements (SL. No / UOM / Qty)
        $email5 = "Dear Supplier,\n" .
            "Please submit your best quotation by ASAP. Delivery Terms: DDP, Ex Works, CIF\n" .
            "SL. No\nLong Text\nUOM\nQty\n01\nBREAKER, CIRCUIT, MANUFACTURER: ABB, MANUFACTURER PART NO: 2CSF204005R2900\n[EA / Each]\n01\n" .
            "Please fill in and include the mandatory details listed below when submitting your quotation:\n" .
            "Certificate of Conformity (CoC) required\nDatasheet required\n" .
            "Country of Origin\nWarranty\n" .
            "Thanks,\nBasira Fida\nPearlcon Business Services Ltd";

        $res5 = $extractor->extract('Urgent RFQ // ABB Circuit Breaker', $email5, 'Basira Fida', 'basira@pearlcon.com');
        $this->assertEquals(Lead::STAGE_RFQ, $res5['stage']);
        $this->assertEquals('ASAP', $res5['closing_date']);
        $this->assertEquals('DDP, EXW, CIF', $res5['incoterms']);
        $this->assertStringContainsString('ABB', $res5['manufacturer']);
        $this->assertStringContainsString('2CSF204005R2900', $res5['part_number']);
        $this->assertStringContainsString('Certificate of Conformity', $res5['mandatory_requirements']);
        $this->assertStringContainsString('Datasheet', $res5['mandatory_requirements']);
        $this->assertCount(1, $res5['line_items']);
        $this->assertEquals('1', $res5['line_items'][0]['quantity']);
        $this->assertEquals('EA', $res5['line_items'][0]['uom']);
    }

    public function test_lead_service_creates_bi_interaction_from_rfq_email(): void
    {
        $account = EmailAccount::create([
            'name' => 'Procurement Desk',
            'email' => 'rfq@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'rfq@bimanager.com',
            'imap_password' => 'secret123',
            'inbox_folder' => 'INBOX',
            'sent_folder' => 'Sent',
            'status' => 'active',
        ]);

        $email = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<rfq-msg-001@pearlcon.com>',
            'direction' => 'incoming',
            'from_name' => 'Insha Mattu',
            'from_email' => 'insha@pearlcon.com',
            'to_email' => 'rfq@bimanager.com',
            'subject' => 'RFQ-2026-101 // IEC Terminal Box Assembly',
            'body_text' => "We are in receipt of an enquiry from one of our valued clients.\n" .
                "Please provide your offer before the closing date: 02.10.2026.\n" .
                "Line item\nDescription\nQuantity\n1\nBOX, ELECTRICAL ASSEMBLE\nPART NUMBER : GK-138-054-000\nOEM: KARL SCHUPP AG\n2 piece\n" .
                "Pearlcon Business Services Ltd",
            'received_at' => now(),
        ]);

        $leadService = app(LeadService::class);
        $lead = $leadService->createLeadFromEmail($email);

        $this->assertNotNull($lead);
        $this->assertEquals('Insha Mattu', $lead->customer_name);
        $this->assertEquals('insha@pearlcon.com', $lead->customer_email);
        $this->assertEquals('RFQ-2026-101', $lead->rfq_reference);
        $this->assertEquals('KARL SCHUPP AG', $lead->manufacturer);
        $this->assertEquals('GK-138-054-000', $lead->part_number);
        $this->assertEquals('02.10.2026', $lead->closing_date);
        $this->assertEquals(1, $lead->line_items_count);
        $this->assertEquals(Lead::STAGE_RFQ, $lead->lead_status);
        $this->assertEquals('not_replied', $lead->reply_status);
    }

    public function test_non_business_spam_emails_are_skipped_while_order_updates_are_kept(): void
    {
        $account = EmailAccount::create([
            'name' => 'Procurement Desk',
            'email' => 'rfq@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'rfq@bimanager.com',
            'imap_password' => 'secret123',
            'inbox_folder' => 'INBOX',
            'sent_folder' => 'Sent',
            'status' => 'active',
        ]);

        $spamEmail = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<spam-001@nasar.com>',
            'direction' => 'incoming',
            'from_name' => 'Nasar',
            'from_email' => 'nasar@thenexteck.com',
            'to_email' => 'rfq@bimanager.com',
            'subject' => 'Faltu email',
            'body_text' => 'Faltu email Faltu email',
            'received_at' => now(),
        ]);

        $orderUpdateEmail = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<update-001@supplier.com>',
            'direction' => 'incoming',
            'from_name' => 'Phoenix Supplier',
            'from_email' => 'orders@phoenix-supplier.com',
            'to_email' => 'rfq@bimanager.com',
            'subject' => 'Order Update & Dispatch Notice - PO-2026-881',
            'body_text' => 'Your order PO-2026-881 has been dispatched via DHL Tracking Number 99887766. Payment confirmation received.',
            'received_at' => now(),
        ]);

        $leadService = app(LeadService::class);
        $this->assertNull($leadService->createLeadFromEmail($spamEmail));
        $this->assertDatabaseMissing('shipment_leads', ['email_id' => $spamEmail->id]);

        $updateLead = $leadService->createLeadFromEmail($orderUpdateEmail);
        $this->assertNotNull($updateLead);
        $this->assertEquals(Lead::STAGE_ORDER_UPDATES, $updateLead->lead_status);
        $this->assertEquals('PO-2026-881', $updateLead->po_number);
    }

    public function test_detect_business_stage_classifies_all_five_bi_manager_steps(): void
    {
        // Step 1: RFQ
        $this->assertEquals(
            Lead::STAGE_RFQ,
            Lead::detectBusinessStage('RFQ-2026-01 // Terminal Blocks', 'We are in receipt of an enquiry. Please send us your best prices before closing date 12.11.2026.')
        );

        // Step 2: Quotation Sharing
        $this->assertEquals(
            Lead::STAGE_QUOTATION_SHARING,
            Lead::detectBusinessStage('Quotation QT-2026-441 Shared for Phoenix Terminal Blocks', 'Please find attached our price offer and commercial quotation.')
        );

        // Step 3: Quotation Approval
        $this->assertEquals(
            Lead::STAGE_QUOTATION_APPROVAL,
            Lead::detectBusinessStage('RE: Quotation QT-2026-441 Approved', 'We accept your quotation and approve the price offer. Please proceed.')
        );

        // Step 4: Final Order Confirmation (PO / SO)
        $this->assertEquals(
            Lead::STAGE_ORDER_CONFIRMATION,
            Lead::detectBusinessStage('Purchase Order PO-2026-500 & Sales Order SO-2026-500 Confirmation', 'Please find attached official Purchase Order PO-2026-500 and Sales Order confirmation.')
        );

        // Step 5: Order Updates (Dispatch / Delivery / Payment)
        $this->assertEquals(
            Lead::STAGE_ORDER_UPDATES,
            Lead::detectBusinessStage('Order Update: Dispatched // Waybill 123456', 'Goods have been dispatched today. Payment advice attached.')
        );

        // Legacy normalization
        $this->assertEquals(Lead::STAGE_RFQ, Lead::normalizeStageKey('new'));
        $this->assertEquals(Lead::STAGE_QUOTATION_SHARING, Lead::normalizeStageKey('quotation_sent'));
        $this->assertEquals(Lead::STAGE_ORDER_CONFIRMATION, Lead::normalizeStageKey('final_lead'));
    }

    public function test_reply_detection_service_upgrades_stages_across_thread(): void
    {
        $account = EmailAccount::create([
            'name' => 'Procurement Desk',
            'email' => 'desk@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'desk@bimanager.com',
            'imap_password' => 'secret123',
            'inbox_folder' => 'INBOX',
            'sent_folder' => 'Sent',
            'status' => 'active',
        ]);

        // Step 1: Incoming RFQ
        $incomingRfq = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<rfq-thread-1@pearlcon.com>',
            'direction' => 'incoming',
            'from_name' => 'Abrar Malik',
            'from_email' => 'abrar@pearlcon.com',
            'to_email' => 'desk@bimanager.com',
            'subject' => 'RFQ-2026-777 // Bearing Sleeve for Pump',
            'body_text' => 'Please send us your best prices before the closing date: 09.11.2026. Part Number: 4229301900, Qty: 1 EA.',
            'received_at' => now()->subHours(4),
        ]);

        $leadService = app(LeadService::class);
        $lead = $leadService->createLeadFromEmail($incomingRfq);
        $this->assertNotNull($lead);
        $this->assertEquals(Lead::STAGE_RFQ, $lead->lead_status);
        $this->assertEquals('not_replied', $lead->reply_status);

        // Step 2: Outgoing Quotation Sharing
        $outgoingQuote = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<quote-reply-2@bimanager.com>',
            'direction' => 'outgoing',
            'from_name' => 'BI Manager Sales',
            'from_email' => 'desk@bimanager.com',
            'to_email' => 'abrar@pearlcon.com',
            'subject' => 'Re: RFQ-2026-777 // Commercial Quotation QT-777 Shared',
            'in_reply_to' => '<rfq-thread-1@pearlcon.com>',
            'body_text' => 'Dear Abrar, please find our quotation price offer attached. Total Price: $1,450 USD.',
            'sent_at' => now()->subHours(3),
        ]);

        $detected = app(ReplyDetectionService::class)->processOutgoingReply($outgoingQuote);
        $this->assertTrue($detected);

        $lead->refresh();
        $this->assertEquals('replied', $lead->reply_status);
        $this->assertEquals(Lead::STAGE_QUOTATION_SHARING, $lead->lead_status);

        // Step 3: Incoming Quotation Approval
        $incomingApproval = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<approval-3@pearlcon.com>',
            'direction' => 'incoming',
            'from_name' => 'Abrar Malik',
            'from_email' => 'abrar@pearlcon.com',
            'to_email' => 'desk@bimanager.com',
            'subject' => 'Re: RFQ-2026-777 // Commercial Quotation QT-777 Shared',
            'body_text' => 'Your quotation is approved and accepted. Please prepare order confirmation.',
            'received_at' => now()->subHours(2),
        ]);

        $leadService->createLeadFromEmail($incomingApproval);
        $lead->refresh();
        $this->assertEquals(Lead::STAGE_QUOTATION_APPROVAL, $lead->lead_status);

        // Step 4: Outgoing PO / SO Confirmation
        $outgoingPoSo = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<po-so-4@bimanager.com>',
            'direction' => 'outgoing',
            'from_name' => 'BI Manager Orders',
            'from_email' => 'desk@bimanager.com',
            'to_email' => 'abrar@pearlcon.com',
            'subject' => 'Re: RFQ-2026-777 // Purchase Order PO-777 & Sales Order SO-777 Confirmation',
            'in_reply_to' => '<approval-3@pearlcon.com>',
            'body_text' => 'Purchase Order PO-777 sent to vendor and Sales Order SO-777 confirmed.',
            'sent_at' => now()->subHour(),
        ]);

        app(ReplyDetectionService::class)->processOutgoingReply($outgoingPoSo);
        $lead->refresh();
        $this->assertEquals(Lead::STAGE_ORDER_CONFIRMATION, $lead->lead_status);
    }

    public function test_vendor_quotation_comparison_and_selection_workflow(): void
    {
        $account = EmailAccount::create([
            'name' => 'Procurement Desk',
            'email' => 'rfq@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'rfq@bimanager.com',
            'imap_password' => 'secret123',
            'status' => 'active',
        ]);

        $lead = Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Insha Mattu',
            'customer_email' => 'insha@pearlcon.com',
            'company_name' => 'Pearlcon Business Services Ltd',
            'rfq_reference' => 'RFQ-2026-901',
            'email_subject' => 'RFQ-2026-901 // ABB Circuit Breaker',
            'shipment_type' => 'electrical',
            'lead_status' => Lead::STAGE_RFQ,
            'reply_status' => 'not_replied',
            'received_date' => now(),
        ]);

        $this->actingAs($this->user);

        // Add Vendor Quote 1
        $res1 = $this->post(route('shipment-leads.leads.vendor-quotes.store', $lead->id), [
            'vendor_name' => 'EuroIndustrial Supply GmbH',
            'vendor_email' => 'quotes@euroindustrial.de',
            'unit_price' => '1,250.00',
            'total_price' => '1,250.00',
            'currency' => 'GBP',
            'delivery_cost' => '95.00',
            'lead_time' => '2 weeks',
            'incoterms' => 'DDP',
            'payment_terms' => 'Net 30 days',
        ]);
        $res1->assertRedirect();

        // Add Vendor Quote 2
        $res2 = $this->post(route('shipment-leads.leads.vendor-quotes.store', $lead->id), [
            'vendor_name' => 'Apex Spares UK Ltd',
            'vendor_email' => 'sales@apexspares.co.uk',
            'unit_price' => '1,120.00',
            'total_price' => '1,120.00',
            'currency' => 'GBP',
            'delivery_cost' => '45.00',
            'lead_time' => '1 week',
            'incoterms' => 'EXW',
            'payment_terms' => '100% advance',
        ]);
        $res2->assertRedirect();

        $this->assertEquals(2, VendorQuote::where('lead_id', $lead->id)->count());

        $bestQuote = VendorQuote::where('lead_id', $lead->id)->where('vendor_name', 'Apex Spares UK Ltd')->first();
        $this->assertNotNull($bestQuote);

        // Select winning quote -> marks is_selected=true, sets quoted_amount on lead, advances -> Quotation Approval
        $selectRes = $this->patch(route('shipment-leads.leads.vendor-quotes.select', [$lead->id, $bestQuote->id]));
        $selectRes->assertRedirect();

        $bestQuote->refresh();
        $lead->refresh();
        $this->assertTrue($bestQuote->is_selected);
        $this->assertEquals('GBP 1,120.00', $lead->quoted_amount);
        $this->assertEquals(Lead::STAGE_QUOTATION_APPROVAL, $lead->lead_status);

        // Delete other quote
        $otherQuote = VendorQuote::where('lead_id', $lead->id)->where('vendor_name', 'EuroIndustrial Supply GmbH')->first();
        $delRes = $this->delete(route('shipment-leads.leads.vendor-quotes.destroy', [$lead->id, $otherQuote->id]));
        $delRes->assertRedirect();
        $this->assertEquals(1, VendorQuote::where('lead_id', $lead->id)->count());
    }

    public function test_bi_manager_routes_and_legacy_redirect(): void
    {
        $this->actingAs($this->user);

        $this->get(route('shipment-leads.dashboard'))->assertStatus(200);
        $this->get(route('shipment-leads.leads.index'))->assertStatus(200);
        $this->get(route('shipment-leads.accounts.index'))->assertStatus(200);

        // Legacy URL redirects cleanly to /bi-manager/*
        $this->get('/shipment-leads/leads')->assertRedirect('/bi-manager/leads');
    }

    public function test_public_home_page_shows_bi_manager_stats_without_login_and_protects_details(): void
    {
        $account = EmailAccount::create([
            'name' => 'Procurement Desk',
            'email' => 'rfq@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'rfq@bimanager.com',
            'imap_password' => 'secret123',
            'status' => 'active',
        ]);

        $email = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<rfq-pub-99@customer.com>',
            'direction' => 'incoming',
            'from_name' => 'John Secret Buyer',
            'from_email' => 'private-john@buyer-corp.com',
            'to_email' => 'rfq@bimanager.com',
            'subject' => 'Confidential RFQ for Phoenix Terminal Blocks',
            'body_text' => 'Secret pricing specs text do not expose publicly',
            'received_at' => now(),
        ]);

        $lead = Lead::create([
            'email_id' => $email->id,
            'email_account_id' => $account->id,
            'customer_name' => 'John Secret Buyer',
            'customer_email' => 'private-john@buyer-corp.com',
            'email_subject' => 'Confidential RFQ for Phoenix Terminal Blocks',
            'shipment_type' => 'electrical',
            'reply_status' => 'not_replied',
            'lead_status' => Lead::STAGE_RFQ,
            'received_date' => now(),
        ]);

        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee('Total Business Interactions');
        $response->assertSee('Waiting For Reply');
        $response->assertSee('Sign In to View Details');
        $response->assertDontSee('private-john@buyer-corp.com');
        $response->assertDontSee('Secret pricing specs text do not expose publicly');

        $this->get(route('shipment-leads.leads.show', $lead->id))->assertRedirect(route('login'));

        $this->actingAs($this->user);
        $authDetailResponse = $this->get(route('shipment-leads.leads.show', $lead->id));
        $authDetailResponse->assertStatus(200);
        $authDetailResponse->assertSee('John Secret Buyer');
    }

    public function test_duplicate_email_subject_only_creates_one_interaction(): void
    {
        $account = EmailAccount::create([
            'name' => 'Support Desk',
            'email' => 'support@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'support@bimanager.com',
            'imap_password' => 'secret123',
            'status' => 'active',
        ]);

        $leadService = app(LeadService::class);

        $email1 = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<rfq-001@customer.com>',
            'direction' => 'incoming',
            'from_name' => 'David Buyer',
            'from_email' => 'david@buyer.com',
            'to_email' => 'support@bimanager.com',
            'subject' => 'FW: Urgent RFQ Phoenix Terminal Blocks',
            'body_text' => 'Please quote 100 pcs Part Number: 3022276, Manufacturer: PHOENIX, Delivery cost to UK.',
            'received_at' => now()->subHours(2),
        ]);

        $lead1 = $leadService->createLeadFromEmail($email1);
        $this->assertNotNull($lead1);

        $email2 = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<rfq-002@customer.com>',
            'direction' => 'incoming',
            'from_name' => 'David Buyer',
            'from_email' => 'david@buyer.com',
            'to_email' => 'support@bimanager.com',
            'subject' => 'Re: FW: Urgent RFQ Phoenix Terminal Blocks',
            'body_text' => 'Following up on our quotation request.',
            'received_at' => now(),
        ]);

        $lead2 = $leadService->createLeadFromEmail($email2);
        $this->assertNotNull($lead2);
        $this->assertEquals($lead1->id, $lead2->id);
        $this->assertEquals(1, Lead::where('email_subject', 'like', '%Urgent RFQ Phoenix Terminal Blocks%')->count());
    }

    public function test_incoming_email_preserves_read_unread_status_and_filtering(): void
    {
        $account = EmailAccount::create([
            'name' => 'Procurement',
            'email' => 'proc@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'proc@bimanager.com',
            'imap_password' => 'secret123',
            'inbox_folder' => 'INBOX',
            'status' => 'active',
        ]);

        $leadService = app(LeadService::class);

        $unreadEmail = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<unread-001@client.com>',
            'direction' => 'incoming',
            'from_name' => 'Alice Buyer',
            'from_email' => 'alice@client.com',
            'to_email' => 'proc@bimanager.com',
            'subject' => 'RFQ for 50 pcs Circuit Breakers',
            'body_text' => 'Please quote 50 pcs Manufacturer: ABB Part Number: 2CSF204005R2900.',
            'is_read' => false,
        ]);
        $unreadLead = $leadService->createLeadFromEmail($unreadEmail);
        $this->assertNotNull($unreadLead);
        $this->assertFalse($unreadLead->is_read);

        $readEmail = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<read-002@client.com>',
            'direction' => 'incoming',
            'from_name' => 'Bob Buyer',
            'from_email' => 'bob@client.com',
            'to_email' => 'proc@bimanager.com',
            'subject' => 'RFQ for 10 pcs Manual Call Points',
            'body_text' => 'Please quote 10 pcs Manufacturer: COOPER Part Number: BGUW4C6C14DSB6RZ.',
            'is_read' => true,
        ]);
        $readLead = $leadService->createLeadFromEmail($readEmail);
        $this->assertNotNull($readLead);
        $this->assertTrue($readLead->is_read);

        $this->actingAs($this->user);

        $unreadRes = $this->get(route('shipment-leads.leads.index', ['is_read' => 'unread']));
        $unreadRes->assertStatus(200);
        $unreadRes->assertSee('Alice Buyer');
        $unreadRes->assertDontSee('Bob Buyer');

        $readRes = $this->get(route('shipment-leads.leads.index', ['is_read' => 'read']));
        $readRes->assertStatus(200);
        $readRes->assertSee('Bob Buyer');
        $readRes->assertDontSee('Alice Buyer');
    }

    public function test_imap_connection_service_configures_ft_peek_fetch_option(): void
    {
        $account = EmailAccount::create([
            'name' => 'Test IMAP Account',
            'email' => 'test@example.com',
            'imap_host' => 'imap.gmail.com',
            'imap_port' => 993,
            'imap_encryption' => 'ssl',
            'imap_username' => 'test@example.com',
            'imap_password' => 'apppassword',
            'status' => 'active',
        ]);

        $imapService = app(\App\Services\Email\ImapConnectionService::class);
        $client = $imapService->getClient($account);
        $config = $client->getConfig()->get('options.fetch');

        $this->assertEquals(\Webklex\PHPIMAP\IMAP::FT_PEEK, $config);
    }

    public function test_internal_emails_and_newsletters_are_excluded_and_pruned(): void
    {
        $account = EmailAccount::create([
            'name' => 'Main Desk',
            'email' => 'info@pearlcon-internal.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'info@pearlcon-internal.com',
            'imap_password' => 'secret123',
            'inbox_folder' => 'INBOX',
            'status' => 'active',
        ]);

        $leadService = app(LeadService::class);

        // Internal colleague same domain
        $internalEmail = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<internal-01@pearlcon-internal.com>',
            'direction' => 'incoming',
            'from_name' => 'Staff Member',
            'from_email' => 'accounts@pearlcon-internal.com',
            'to_email' => 'info@pearlcon-internal.com',
            'subject' => 'Internal RFQ follow up',
            'body_text' => 'Part Number: 3022276, Qty: 100 pcs',
            'is_read' => false,
        ]);
        $this->assertNull($leadService->createLeadFromEmail($internalEmail));

        // Newsletter / Membership
        $newsletterEmail = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<news-01@association.com>',
            'direction' => 'incoming',
            'from_name' => 'Trade Assoc',
            'from_email' => 'newsletter@association.com',
            'to_email' => 'info@pearlcon-internal.com',
            'subject' => 'Monthly Report & Membership Renewal',
            'body_text' => 'Unsubscribe at any time.',
            'is_read' => false,
        ]);
        $this->assertNull($leadService->createLeadFromEmail($newsletterEmail));

        // Prune mistaken lead created directly in DB
        $badLead = Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Internal Accounts',
            'customer_email' => 'accounts@pearlcon-internal.com',
            'email_subject' => 'Internal note',
            'original_content' => 'Internal',
            'lead_status' => Lead::STAGE_RFQ,
            'reply_status' => 'not_replied',
        ]);

        $goodLead = Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'External Buyer',
            'customer_email' => 'buyer@externalclient.com',
            'email_subject' => 'RFQ // Pump Bearing',
            'original_content' => 'Please quote Qty: 2 EA',
            'lead_status' => Lead::STAGE_RFQ,
            'reply_status' => 'not_replied',
        ]);

        $pruned = $leadService->pruneNonLeads();
        $this->assertGreaterThanOrEqual(1, $pruned);
        $this->assertDatabaseMissing('shipment_leads', ['id' => $badLead->id]);
        $this->assertDatabaseHas('shipment_leads', ['id' => $goodLead->id]);
    }

    public function test_excluded_domain_and_keyword_filtering_and_crud(): void
    {
        ExcludedDomain::create([
            'domain' => 'spamvendor.com',
            'description' => 'Marketing blasts',
            'is_active' => true,
        ]);
        ExcludedKeyword::create([
            'keyword' => 'webinar invite',
            'description' => 'Event promo',
            'is_active' => true,
        ]);

        $account = EmailAccount::create([
            'name' => 'Desk',
            'email' => 'desk@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'desk@bimanager.com',
            'imap_password' => 'secret123',
            'status' => 'active',
        ]);

        $leadService = app(LeadService::class);

        $domainEmail = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<dom-01@spamvendor.com>',
            'direction' => 'incoming',
            'from_email' => 'alerts@updates.spamvendor.com',
            'subject' => 'RFQ Update 100 pcs',
            'body_text' => 'Part Number: 123',
        ]);
        $this->assertNull($leadService->createLeadFromEmail($domainEmail));

        $keywordEmail = Email::create([
            'email_account_id' => $account->id,
            'message_id' => '<kw-01@promo.com>',
            'direction' => 'incoming',
            'from_email' => 'events@promo.com',
            'subject' => 'Webinar Invite: Procurement 2026 RFQ Trends',
            'body_text' => 'Join our webinar for 50 pcs special.',
        ]);
        $this->assertNull($leadService->createLeadFromEmail($keywordEmail));

        $this->actingAs($this->user);

        // Domain CRUD
        $this->post(route('shipment-leads.excluded-domains.store'), [
            'domain' => 'https://www.noise-example.com/',
            'description' => 'Noise',
            'prune_existing' => 1,
        ])->assertRedirect(route('shipment-leads.excluded-domains.index'));
        $this->assertDatabaseHas('shipment_excluded_domains', ['domain' => 'noise-example.com']);

        // Mark not a lead
        $falseLead = Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Noise Sender',
            'customer_email' => 'info@vendorlines.com',
            'email_subject' => 'Unwanted Catalog',
            'lead_status' => Lead::STAGE_RFQ,
            'reply_status' => 'not_replied',
        ]);

        $this->delete(route('shipment-leads.leads.mark-not-lead', $falseLead->id), [
            'exclude_domain' => 1,
        ])->assertRedirect(route('shipment-leads.leads.index'));

        $this->assertDatabaseMissing('shipment_leads', ['id' => $falseLead->id]);
        $this->assertDatabaseHas('shipment_excluded_domains', ['domain' => 'vendorlines.com', 'is_active' => true]);
    }

    public function test_sync_all_lead_stages_and_dashboard_filters(): void
    {
        $account = EmailAccount::create([
            'name' => 'Ops',
            'email' => 'ops@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'ops@bimanager.com',
            'imap_password' => 'secret123',
            'status' => 'active',
        ]);

        $leadQuote = Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Buyer A',
            'customer_email' => 'a@buyer.com',
            'email_subject' => 'Quotation QT-9001 Price Offer Shared',
            'original_content' => 'Please find commercial offer for 100 pcs.',
            'shipment_type' => 'electrical',
            'lead_status' => Lead::STAGE_RFQ,
            'reply_status' => 'replied',
            'received_date' => now(),
        ]);

        $leadPo = Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Buyer B',
            'customer_email' => 'b@buyer.com',
            'email_subject' => 'Purchase Order PO-2026-445 Confirmation',
            'original_content' => 'Official PO-2026-445 confirmed.',
            'shipment_type' => 'mechanical',
            'lead_status' => Lead::STAGE_QUOTATION_SHARING,
            'reply_status' => 'replied',
            'received_date' => now(),
        ]);

        $leadUpdate = Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Supplier C',
            'customer_email' => 'c@supplier.com',
            'email_subject' => 'Order Update: Dispatched via DHL',
            'original_content' => 'Dispatched today, payment confirmation attached.',
            'shipment_type' => 'safety_fire',
            'lead_status' => Lead::STAGE_ORDER_CONFIRMATION,
            'reply_status' => 'replied',
            'received_date' => now(),
        ]);

        $updated = app(LeadService::class)->syncAllLeadStages();
        $this->assertEquals(3, $updated);

        $this->assertEquals(Lead::STAGE_QUOTATION_SHARING, $leadQuote->fresh()->lead_status);
        $this->assertEquals(Lead::STAGE_ORDER_CONFIRMATION, $leadPo->fresh()->lead_status);
        $this->assertEquals(Lead::STAGE_ORDER_UPDATES, $leadUpdate->fresh()->lead_status);

        $dashRes = $this->actingAs($this->user)->get(route('shipment-leads.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Client RFQ');
        $dashRes->assertSee('Supplier Quotation');
        $dashRes->assertSee('Client Order Confirmation');

        $poIndexRes = $this->actingAs($this->user)->get(route('shipment-leads.leads.index', ['lead_status' => Lead::STAGE_ORDER_CONFIRMATION]));
        $poIndexRes->assertOk();
        $poIndexRes->assertSee('Purchase Order PO-2026-445 Confirmation');
        $poIndexRes->assertDontSee('Quotation QT-9001 Price Offer Shared');
    }

    public function test_customer_reports_index_and_details_with_bi_manager_tabs(): void
    {
        $account = EmailAccount::create([
            'name' => 'Support Desk',
            'email' => 'desk@bimanager.com',
            'imap_host' => 'imap.bimanager.com',
            'imap_port' => 993,
            'imap_username' => 'desk@bimanager.com',
            'imap_password' => 'secret123',
            'status' => 'active',
        ]);

        Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Insha Mattu',
            'customer_email' => 'insha@pearlcon.com',
            'company_name' => 'Pearlcon Business Services Ltd',
            'email_subject' => 'Quotation QT-1001 // Terminal Box',
            'shipment_type' => 'electrical',
            'lead_status' => Lead::STAGE_QUOTATION_SHARING,
            'reply_status' => 'replied',
            'received_date' => now()->subDays(2),
        ]);

        Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Insha Mattu',
            'customer_email' => 'insha@pearlcon.com',
            'company_name' => 'Pearlcon Business Services Ltd',
            'email_subject' => 'Purchase Order PO-2026-500 // Terminal Box',
            'po_number' => 'PO-2026-500',
            'shipment_type' => 'electrical',
            'lead_status' => Lead::STAGE_ORDER_CONFIRMATION,
            'reply_status' => 'replied',
            'received_date' => now()->subDay(),
        ]);

        Lead::create([
            'email_account_id' => $account->id,
            'customer_name' => 'Bob Beta',
            'customer_email' => 'bob@beta.com',
            'company_name' => 'Beta Engineering',
            'email_subject' => 'RFQ // Sleeve Bearing 4229301900',
            'shipment_type' => 'mechanical',
            'lead_status' => Lead::STAGE_RFQ,
            'reply_status' => 'not_replied',
            'received_date' => now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('shipment-leads.customer-reports.index'));
        $response->assertOk();
        $response->assertSee('Buyer &amp; Vendor Interaction Report', false);
        $response->assertSee('insha@pearlcon.com');
        $response->assertSee('bob@beta.com');

        $this->actingAs($this->user)
            ->get(route('shipment-leads.customer-reports.index', ['filter' => 'has_quotations']))
            ->assertOk()
            ->assertSee('insha@pearlcon.com')
            ->assertDontSee('bob@beta.com');

        $this->actingAs($this->user)
            ->get(route('shipment-leads.customer-reports.index', ['filter' => 'unreplied_only']))
            ->assertOk()
            ->assertSee('bob@beta.com')
            ->assertDontSee('insha@pearlcon.com');

        $detailsResponse = $this->actingAs($this->user)
            ->get(route('shipment-leads.customer-reports.show', ['email' => 'insha@pearlcon.com']));
        $detailsResponse->assertOk();
        $detailsResponse->assertSee('Insha Mattu');
        $detailsResponse->assertSee('Quotation QT-1001 // Terminal Box');
        $detailsResponse->assertSee('Purchase Order PO-2026-500 // Terminal Box');

        $this->actingAs($this->user)
            ->get(route('shipment-leads.customer-reports.show', ['email' => 'insha@pearlcon.com', 'tab' => 'final']))
            ->assertOk()
            ->assertSee('Purchase Order PO-2026-500 // Terminal Box')
            ->assertDontSee('Quotation QT-1001 // Terminal Box');

        $this->actingAs($this->user)
            ->get(route('shipment-leads.customer-reports.show', ['email' => 'nonexistent@nowhere.com']))
            ->assertRedirect(route('shipment-leads.customer-reports.index'));
    }

    public function test_database_migration_and_seed_web_routes(): void
    {
        // 1. Web migration route
        $migrateResponse = $this->get('/migrate');
        $migrateResponse->assertStatus(200);
        $migrateResponse->assertSee('Database Migration');

        // 2. Web migration with seed route
        $seedResponse = $this->get('/migrate-seed');
        $seedResponse->assertStatus(200);
        $seedResponse->assertSee('Database Migration &amp; Seeding Complete!', false);
        $seedResponse->assertSee('admin@company.com');
    }
}
