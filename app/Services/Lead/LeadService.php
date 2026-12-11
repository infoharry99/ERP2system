<?php

namespace App\Services\Lead;

use App\Models\ShipmentLead\Email;
use App\Models\ShipmentLead\ExcludedDomain;
use App\Models\ShipmentLead\ExcludedKeyword;
use App\Models\ShipmentLead\Lead;
use App\Models\ShipmentLead\WorkflowTab;
use Illuminate\Support\Facades\Log;

class LeadService
{
    protected ShipmentExtractionService $extractionService;
    protected OpenAiLeadExtractionService $openAiService;

    protected const STAGE_ORDER = [
        Lead::STAGE_RFQ => 1,
        Lead::STAGE_QUOTATION_SHARING => 2,
        Lead::STAGE_QUOTATION_APPROVAL => 3,
        Lead::STAGE_ORDER_CONFIRMATION => 4,
        Lead::STAGE_ORDER_UPDATES => 5,
    ];

    public function __construct(
        ShipmentExtractionService $extractionService,
        OpenAiLeadExtractionService $openAiService
    ) {
        $this->extractionService = $extractionService;
        $this->openAiService = $openAiService;
    }

    public function createLeadFromEmail(Email $email): ?Lead
    {
        $existingLead = Lead::where('email_id', $email->id)->first();
        if ($existingLead) {
            return $existingLead;
        }

        $subject = $email->subject ?? '';
        $bodyText = $email->body_text ?: strip_tags($email->body_html ?? '');

        // 1. HARD EXCLUSION: Reject excluded domains/keywords, internal emails, automated spam, bounces, newsletters
        if ($this->isNonLeadEmail($email, $subject, $bodyText)) {
            Log::info("Filter classified email ID #{$email->id} (Subject: '{$subject}', Sender: '{$email->from_email}') as NON-BUSINESS / EXCLUDED. Skipping.");
            return null;
        }

        // Prevent duplicate records for the same normalized email subject thread; advance stage if applicable
        $existingLeadBySubject = $this->findExistingLeadBySubject($subject, $email);
        if ($existingLeadBySubject) {
            $detectedStage = Lead::detectBusinessStage($subject, $bodyText, $email->direction ?? 'incoming');
            $currentRank = self::STAGE_ORDER[$existingLeadBySubject->lead_status] ?? 0;
            $newRank = self::STAGE_ORDER[$detectedStage] ?? 0;

            $stageUpdates = [];
            if ($newRank > $currentRank) {
                $stageUpdates['lead_status'] = $detectedStage;
                $stageUpdates['email_subject'] = $subject;
            }

            // Backfill PO / SO / order update status if newly present in thread email
            $extractedUpdate = $this->extractionService->extract($subject, $bodyText, $email->from_name, $email->from_email, $email->direction ?? 'incoming');
            foreach (['po_number', 'so_number', 'rfq_reference', 'quoted_amount', 'order_update_status', 'lead_time', 'payment_terms'] as $field) {
                if (empty($existingLeadBySubject->$field) && !empty($extractedUpdate[$field])) {
                    $stageUpdates[$field] = $extractedUpdate[$field];
                }
            }

            if (!empty($stageUpdates)) {
                $existingLeadBySubject->update($stageUpdates);
            }

            Log::info("BI Interaction with same subject already exists (ID #{$existingLeadBySubject->id}). Merged/updated stage.");
            return $existingLeadBySubject;
        }

        $extracted = null;
        $isGenuineBusinessInteraction = false;

        // 2. Try AI-powered OpenAI Extraction if API Key is configured
        if ($this->openAiService->isConfigured()) {
            $aiResult = $this->openAiService->extract(
                $subject,
                $bodyText,
                $email->from_name,
                $email->from_email
            );

            if ($aiResult !== null) {
                if (empty($aiResult['is_shipment_lead'])) {
                    Log::info("OpenAI classified email ID #{$email->id} (Subject: '{$subject}') as NON-BUSINESS EMAIL. Skipping.");
                    return null;
                }

                $isGenuineBusinessInteraction = true;
                $extracted = $aiResult;
            }
        }

        // 3. Fallback to Rule-based Extraction Service if OpenAI was not available or failed
        if ($extracted === null) {
            $extracted = $this->extractionService->extract(
                $subject,
                $bodyText,
                $email->from_name,
                $email->from_email,
                $email->direction ?? 'incoming'
            );

            $isGenuineBusinessInteraction = $this->isShipmentInquiry($extracted, $subject, $bodyText);
        }

        if (!$isGenuineBusinessInteraction && WorkflowTab::subjectMatchesAnyTab($subject)) {
            $isGenuineBusinessInteraction = true;
        }

        if (!$isGenuineBusinessInteraction) {
            Log::info("Rule filter classified email ID #{$email->id} (Subject: '{$subject}') as NON-BUSINESS EMAIL. Skipping.");
            return null;
        }

        $sanitizedContent = $this->sanitizeHtml($email->body_html ?: nl2br(e($bodyText)));
        $stage = $extracted['stage'] ?? Lead::detectBusinessStage($subject, $bodyText, $email->direction ?? 'incoming');
        if (!array_key_exists($stage, Lead::STAGES)) {
            $stage = Lead::detectBusinessStage($subject, $bodyText, $email->direction ?? 'incoming');
        }

        $lineItems = $extracted['line_items'] ?? [];
        if (!is_array($lineItems)) {
            $lineItems = [];
        }

        $lead = Lead::create([
            'email_id' => $email->id,
            'email_account_id' => $email->email_account_id,
            'customer_name' => $extracted['customer_name'] ?? $email->from_name ?? 'Unknown',
            'customer_email' => $email->from_email,
            'customer_phone' => $extracted['customer_phone'] ?? null,
            'company_name' => $extracted['company_name'] ?? null,
            'email_subject' => $email->subject ?? 'No Subject',
            'rfq_reference' => $extracted['rfq_reference'] ?? null,
            'po_number' => $extracted['po_number'] ?? null,
            'so_number' => $extracted['so_number'] ?? null,
            'project_name' => $extracted['project_name'] ?? null,
            'closing_date' => $extracted['closing_date'] ?? null,
            'delivery_location' => $extracted['delivery_location'] ?? null,
            'lead_time' => $extracted['lead_time'] ?? null,
            'payment_terms' => $extracted['payment_terms'] ?? null,
            'manufacturer' => $extracted['manufacturer'] ?? null,
            'part_number' => $extracted['part_number'] ?? null,
            'line_items' => $lineItems,
            'line_items_count' => count($lineItems),
            'mandatory_requirements' => $extracted['mandatory_requirements'] ?? null,
            'quoted_amount' => $extracted['quoted_amount'] ?? null,
            'order_update_status' => $extracted['order_update_status'] ?? null,
            'interaction_role' => ($stage === Lead::STAGE_QUOTATION_SHARING) ? 'vendor_quote' : 'buyer_rfq',
            'ai_summary' => $extracted['ai_summary'] ?? null,
            'original_content' => $sanitizedContent,
            'received_date' => $email->received_at ?? $email->created_at,
            'shipment_type' => $extracted['shipment_type'] ?? 'general',
            'origin' => $extracted['origin'] ?? null,
            'destination' => $extracted['destination'] ?? ($extracted['delivery_location'] ?? null),
            'pol' => $extracted['pol'] ?? null,
            'pod' => $extracted['pod'] ?? null,
            'pickup_address' => $extracted['pickup_address'] ?? null,
            'delivery_address' => $extracted['delivery_address'] ?? null,
            'commodity' => $extracted['commodity'] ?? null,
            'weight' => $extracted['weight'] ?? null,
            'dimensions' => $extracted['dimensions'] ?? null,
            'quantity' => $extracted['quantity'] ?? null,
            'pallets' => $extracted['pallets'] ?? null,
            'container_type' => $extracted['container_type'] ?? null,
            'shipment_date' => $extracted['shipment_date'] ?? ($extracted['closing_date'] ?? null),
            'incoterms' => $extracted['incoterms'] ?? null,
            'lead_status' => $stage,
            'reply_status' => 'not_replied',
            'is_read' => (bool) ($email->is_read ?? false),
        ]);

        Log::info("Created BI Manager Interaction ID #{$lead->id} (Stage: {$stage}) from Email ID #{$email->id}");

        return $lead;
    }

    /**
     * Determine if an incoming email is definitely NOT a BI Manager business interaction.
     * Note: Order Updates (dispatch, delivery, payment advice/confirmation) and PO/SO emails ARE valid business emails.
     */
    public function isNonLeadEmail(?Email $email, string $subject, string $bodyText, ?string $senderEmail = null, ?string $mailboxEmail = null): bool
    {
        $fromEmail = strtolower(trim($senderEmail ?? $email->from_email ?? ''));
        $subjectLower = strtolower(trim($subject));
        $fullContent = $subjectLower . ' ' . strtolower(trim($bodyText));

        // 0. Excluded Domains table check
        if (!empty($fromEmail) && ExcludedDomain::isDomainExcluded($fromEmail)) {
            Log::info("Filter classified email from '{$fromEmail}' as EXCLUDED DOMAIN.");
            return true;
        }

        // 0.1 Excluded Subject Keywords / Phrases check
        if (!empty($subject) && ExcludedKeyword::isSubjectExcluded($subject)) {
            Log::info("Filter classified email (Subject: '{$subject}') as EXCLUDED KEYWORD/PHRASE.");
            return true;
        }

        // 1. Internal colleague emails (sender domain matches mailbox account domain)
        $accountEmail = strtolower(trim($mailboxEmail ?? $email?->account?->email ?? ''));
        if (!empty($accountEmail) && str_contains($accountEmail, '@') && str_contains($fromEmail, '@')) {
            $accDomain = substr(strrchr($accountEmail, "@"), 1);
            $fromDomain = substr(strrchr($fromEmail, "@"), 1);
            if (!empty($accDomain) && $accDomain === $fromDomain) {
                return true;
            }
        }

        // 2. Automated system, newsletter, no-reply, marketing senders
        if (preg_match('/^(noreply|no-reply|donotreply|mailer-daemon|postmaster|bounce|news|newsletter|marketing|agencymanagement|support)@/i', $fromEmail)) {
            return true;
        }
        if (str_contains($fromEmail, 'report.') || str_contains($fromEmail, 'hmrc.gov.uk')) {
            return true;
        }

        // 3. Admin, Membership renewals, HR, Document Signing, Marketing blasts
        $adminPattern = '/\b(membership\s+renewal|e-stamp|sign\s+plus|password\s+reset|job\s+application|unsubscribe|webinar|monthly\s+report|weekly\s+report|market\s+report|holiday\s+notice)\b/i';
        if (preg_match($adminPattern, $subjectLower)) {
            return true;
        }

        // 4. General system / test spam / OOO
        if (preg_match('/(undeliverable|delivery status notification|mail delivery system|out of office|auto-reply|autoreply|password reset|verify your email|faltu|test email)/i', $fullContent)) {
            return true;
        }

        return false;
    }

    /**
     * Determine if an email belongs to the 5-step BI Manager workflow:
     * 1. RFQ (Request for Quotation)
     * 2. Quotation Sharing
     * 3. Quotation Approval
     * 4. Final Order Confirmation (PO / SO)
     * 5. Order Updates (processing, dispatch, delivery, payment)
     */
    public function isShipmentInquiry(array $extracted, string $subject, string $bodyText): bool
    {
        $content = strtolower($subject . ' ' . $bodyText);

        // 1. RFQ / Quotation / Approval / Order Confirmation / Order Update intent
        $hasBiIntent = (bool) preg_match(
            '/\b(rfq|request\s+for\s+quotation|quote|quotation|enquiry|inquiry|best\s+prices|provide\s+your\s+offer|closing\s+date|deadline|price\s+offer|commercial\s+offer|proforma|quotation\s+approv|quote\s+approv|accept(?:ed)?\s+your\s+quot|purchase\s+order|sales\s+order|order\s+confirmation|\bpo\b|\bso\b|order\s+update|dispatched|dispatch\s+notice|delivery\s+update|tracking\s+number|payment\s+advice|payment\s+confirmation|remittance|invoice\s+paid|qglt)\b/i',
            $content
        );

        if (!$hasBiIntent) {
            return false;
        }

        // 2. Concrete commercial / product / order specification
        $hasLineItems = !empty($extracted['line_items']);
        $hasPartOrMfg = !empty($extracted['part_number']) || !empty($extracted['manufacturer']);
        $hasRefs = !empty($extracted['rfq_reference']) || !empty($extracted['po_number']) || !empty($extracted['so_number']);
        $hasTermsOrLoc = !empty($extracted['incoterms']) || !empty($extracted['delivery_location']) || !empty($extracted['closing_date']) || !empty($extracted['payment_terms']);
        $hasQuantityOrSpec = !empty($extracted['quantity']) || !empty($extracted['weight']) || !empty($extracted['quoted_amount']) || !empty($extracted['order_update_status']);
        $hasProcurementSignals = (bool) preg_match('/\b(part\s*no|part\s*number|manufacturer|oem|uom|quantity|line\s+item|sl\.?\s*no|lead\s+time|certificate\s+of\s+conformity|datasheet|purchase\s+order|sales\s+order|order\s+confirmation|quotation\s+approv|dispatch|delivery|payment\s+(?:advice|confirmation|received|terms)|remittance|unit\s+price|\d+\s*(?:pcs?|pieces?|ea|nos|sets?|units?))\b/i', $content);

        return $hasLineItems || $hasPartOrMfg || $hasRefs || $hasTermsOrLoc || $hasQuantityOrSpec || $hasProcurementSignals;
    }

    public function sanitizeHtml(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        $clean = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $clean = preg_replace('/on[a-z]+\s*=\s*(["\']).*?\1/i', '', $clean);
        $clean = preg_replace('/javascript\s*:/i', '', $clean);

        return $clean;
    }

    /**
     * Normalize email subjects by stripping Re:, Fwd:, FW: prefixes and tags.
     */
    public static function normalizeSubject(?string $subject): string
    {
        if (empty($subject)) {
            return '';
        }

        $cleaned = trim($subject);

        $pattern = '/^(\s*(\[(external|ext|spam)\]|(re|fwd|fw|sv|vs|aw)\s*(\[\d+\])?\s*:)\s*)+/i';
        while (preg_match($pattern, $cleaned)) {
            $cleaned = preg_replace($pattern, '', $cleaned);
        }

        $cleaned = preg_replace('/\s+/', ' ', $cleaned);

        return strtolower(trim($cleaned));
    }

    /**
     * Find an existing interaction with the same email subject.
     */
    public function findExistingLeadBySubject(?string $subject, ?Email $email = null): ?Lead
    {
        if (empty($subject)) {
            return null;
        }

        $rawTrimmed = trim($subject);
        $normalized = self::normalizeSubject($rawTrimmed);

        if (empty($normalized)) {
            return null;
        }

        $genericSubjects = ['no subject', '(no subject)', 'none'];
        if (in_array($normalized, $genericSubjects, true)) {
            if ($email) {
                return Lead::whereRaw('LOWER(customer_email) = ?', [strtolower(trim($email->from_email))])
                    ->whereRaw('LOWER(TRIM(email_subject)) = ?', [strtolower($rawTrimmed)])
                    ->latest('received_date')
                    ->first();
            }
            return null;
        }

        $directMatch = Lead::whereRaw('LOWER(TRIM(email_subject)) = ?', [strtolower($rawTrimmed)])->first();
        if ($directMatch) {
            return $directMatch;
        }

        $leads = Lead::whereNotNull('email_subject')->get();
        foreach ($leads as $lead) {
            $leadNorm = self::normalizeSubject($lead->email_subject);
            if ($leadNorm === $normalized) {
                return $lead;
            }

            if (strlen($leadNorm) >= 15 && strlen($normalized) >= 15) {
                if ($email && !empty($email->from_email) && !empty($lead->customer_email)
                    && strtolower(trim($email->from_email)) === strtolower(trim($lead->customer_email))) {
                    if (str_starts_with($normalized, $leadNorm) || str_starts_with($leadNorm, $normalized)
                        || str_contains($normalized, $leadNorm) || str_contains($leadNorm, $normalized)) {
                        return $lead;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Deduplicate existing leads by email subject (merges notes/data and removes duplicates).
     */
    public function deduplicateExistingLeads(): int
    {
        $leads = Lead::with(['leadNotes', 'vendorQuotes'])->orderBy('id', 'asc')->get();
        $seen = [];
        $deletedCount = 0;

        foreach ($leads as $lead) {
            $normalized = self::normalizeSubject($lead->email_subject);
            if (empty($normalized) || in_array($normalized, ['no subject', '(no subject)', 'none'], true)) {
                continue;
            }

            if (isset($seen[$normalized])) {
                $primaryLead = $seen[$normalized];

                foreach ($lead->leadNotes as $note) {
                    $note->update(['lead_id' => $primaryLead->id]);
                }
                foreach ($lead->vendorQuotes as $quote) {
                    $quote->update(['lead_id' => $primaryLead->id]);
                }

                $fieldsToBackfill = [
                    'rfq_reference', 'po_number', 'so_number', 'project_name', 'closing_date',
                    'delivery_location', 'lead_time', 'payment_terms', 'manufacturer',
                    'part_number', 'line_items', 'mandatory_requirements', 'quoted_amount',
                    'order_update_status', 'ai_summary', 'customer_phone', 'company_name',
                    'incoterms', 'quantity', 'shipment_type',
                ];
                $updates = [];
                foreach ($fieldsToBackfill as $field) {
                    if (empty($primaryLead->$field) && !empty($lead->$field)) {
                        $updates[$field] = $lead->$field;
                        $primaryLead->$field = $lead->$field;
                    }
                }

                if ($lead->reply_status === 'replied' && $primaryLead->reply_status !== 'replied') {
                    $updates['reply_status'] = 'replied';
                    $updates['replied_at'] = $lead->replied_at;
                    $updates['replied_by_email_account_id'] = $lead->replied_by_email_account_id;
                    $updates['reply_message_id'] = $lead->reply_message_id;
                }

                $primaryRank = self::STAGE_ORDER[$primaryLead->lead_status] ?? 0;
                $dupRank = self::STAGE_ORDER[$lead->lead_status] ?? 0;
                if ($dupRank > $primaryRank) {
                    $updates['lead_status'] = $lead->lead_status;
                    $updates['email_subject'] = $lead->email_subject;
                }

                if (!empty($updates)) {
                    $primaryLead->update($updates);
                }

                $lead->delete();
                $deletedCount++;
            } else {
                $seen[$normalized] = $lead;
            }
        }

        return $deletedCount;
    }

    /**
     * Scan and remove false-positive non-business leads.
     */
    public function pruneNonLeads(): int
    {
        $leads = Lead::with(['email.account', 'account', 'leadNotes'])->get();
        $deletedCount = 0;

        foreach ($leads as $lead) {
            $bodyPlain = strip_tags((string) ($lead->original_content ?? ''));
            $mailboxEmail = $lead->account?->email ?? $lead->email?->account?->email;
            if ($this->isNonLeadEmail($lead->email, $lead->email_subject ?? '', $bodyPlain, $lead->customer_email, $mailboxEmail)) {
                $lead->leadNotes()->delete();
                $lead->vendorQuotes()->delete();
                $lead->delete();
                $deletedCount++;
            }
        }

        return $deletedCount;
    }

    public function pruneLeadsForDomain(string $domain): int
    {
        $domain = strtolower(trim($domain));
        $domain = ltrim($domain, '@');
        if (str_starts_with($domain, 'www.')) {
            $domain = substr($domain, 4);
        }

        $leads = Lead::where(function ($query) use ($domain) {
            $query->where('customer_email', 'like', '%@' . $domain)
                  ->orWhere('customer_email', 'like', '%@%.' . $domain);
        })->get();

        $count = 0;
        foreach ($leads as $lead) {
            $lead->leadNotes()->delete();
            $lead->vendorQuotes()->delete();
            $lead->delete();
            $count++;
        }

        return $count;
    }

    public function pruneLeadsForKeyword(string $keyword): int
    {
        $keyword = strtolower(trim($keyword));
        if (empty($keyword)) {
            return 0;
        }

        $leads = Lead::where('email_subject', 'like', "%{$keyword}%")->get();

        $count = 0;
        foreach ($leads as $lead) {
            $lead->leadNotes()->delete();
            $lead->vendorQuotes()->delete();
            $lead->delete();
            $count++;
        }

        return $count;
    }

    /**
     * Synchronize and normalize stages across all leads in the database into the 5 BI Manager steps.
     */
    public function syncAllLeadStages(): int
    {
        $leads = Lead::with('email')->get();
        $updatedCount = 0;

        foreach ($leads as $lead) {
            $bodyPlain = strip_tags((string) ($lead->original_content ?? ''));
            $stage = Lead::detectBusinessStage($lead->email_subject, $bodyPlain, $lead->email?->direction ?? 'incoming');

            if ($lead->email && $lead->email->thread_id) {
                $threadEmails = Email::where('email_account_id', $lead->email_account_id)
                    ->where('thread_id', $lead->email->thread_id)
                    ->get();
                foreach ($threadEmails as $te) {
                    $teStage = Lead::detectBusinessStage($te->subject, $te->body_text ?: strip_tags($te->body_html ?? ''), $te->direction ?? 'incoming');
                    if ((self::STAGE_ORDER[$teStage] ?? 0) > (self::STAGE_ORDER[$stage] ?? 0)) {
                        $stage = $teStage;
                    }
                }
            }

            $normalizedCurrent = Lead::normalizeStageKey($lead->lead_status);
            $currentRank = self::STAGE_ORDER[$normalizedCurrent] ?? 0;
            $detectedRank = self::STAGE_ORDER[$stage] ?? 0;

            $targetStage = ($detectedRank >= $currentRank) ? $stage : $normalizedCurrent;

            if ($lead->lead_status !== $targetStage) {
                $updates = ['lead_status' => $targetStage];
                if (in_array($targetStage, [Lead::STAGE_QUOTATION_SHARING, Lead::STAGE_QUOTATION_APPROVAL, Lead::STAGE_ORDER_CONFIRMATION, Lead::STAGE_ORDER_UPDATES], true)) {
                    $updates['reply_status'] = 'replied';
                }
                $lead->update($updates);
                $updatedCount++;
            }
        }

        return $updatedCount;
    }
}
