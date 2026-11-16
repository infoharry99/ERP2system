<?php

namespace App\Services\Lead;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiLeadExtractionService
{
    protected ?string $apiKey;
    protected string $model;

    public function __construct()
    {
        $this->apiKey = config('services.openai.api_key') ?: env('OPENAI_API_KEY');
        $this->model = config('services.openai.model') ?: env('OPENAI_MODEL', 'gpt-4o-mini');
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Use OpenAI API to classify incoming/outgoing B2B email for BI Manager and extract RFQ/Quotation/Order details.
     */
    public function extract(string $subject, string $bodyText, ?string $fromName = null, ?string $fromEmail = null): ?array
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $systemPrompt = <<<PROMPT
You are an expert B2B Procurement & RFQ Interaction AI Assistant for "BI Manager", a platform simplifying RFQ management, vendor quotation comparison, approvals, and order lifecycle tracking between buyers and vendors.

YOUR TASK:
1. Determine if the email is a GENUINE BI MANAGER BUSINESS INTERACTION across any of the 5 stages:
   - "rfq": RFQ (Request for Quotation) — email requesting product/service pricing, part numbers, OEMs, quantities, closing dates.
   - "quotation_sharing": Quotation Sharing — sending or receiving a quotation / price offer / commercial proposal.
   - "quotation_approval": Quotation Approval — confirming acceptance/approval of a quotation.
   - "order_confirmation": Final Order Confirmation — Purchase Order (PO) confirmation sent to suppliers or Sales Order (SO) confirmation sent to customers.
   - "order_updates": Order Updates — order processing, dispatch, delivery tracking, or payment-related emails.
2. If it is NOT a business interaction (e.g. spam, bounce notification, newsletter, marketing blast, out-of-office, password reset, test email), set "is_shipment_lead": false.
3. Extract all structured procurement/order parameters cleanly into JSON.

OUTPUT REQUIREMENTS:
Return ONLY valid JSON matching this schema:
{
  "is_shipment_lead": true or false,
  "stage": "rfq" | "quotation_sharing" | "quotation_approval" | "order_confirmation" | "order_updates",
  "confidence_score": float between 0.0 and 1.0,
  "reason": "Short explanation for classification",
  "ai_summary": "3 concise bullet points (starting with •) covering: 1. Stage & Product/Part summary, 2. OEM/Manufacturer, Part Numbers & Quantities, 3. Closing Date, Delivery Terms & Mandatory Requirements.",
  "customer_name": "Contact person name or null",
  "customer_phone": "Phone number or null",
  "company_name": "Buyer or vendor company name or null",
  "shipment_type": "electrical" | "mechanical" | "instrumentation" | "safety_fire" | "industrial_spares" | "services" | "general",
  "rfq_reference": "RFQ reference number or null",
  "po_number": "Purchase Order number or null",
  "so_number": "Sales Order number or null",
  "project_name": "Project name or null",
  "closing_date": "Quote closing date / deadline or null",
  "delivery_location": "Delivery country/city/address or null",
  "incoterms": "EXW, DDP, CIF, FOB, etc. or null",
  "payment_terms": "Payment terms or null",
  "lead_time": "Lead time or null",
  "manufacturer": "Primary manufacturer / OEM(s) or null",
  "part_number": "Primary part number(s) or null",
  "quantity": "Total or summary quantity or null",
  "quoted_amount": "Total quoted/order amount if present or null",
  "mandatory_requirements": "Comma-separated mandatory requirements (e.g. Certificate of Conformity, Datasheets, Country of Origin, Warranty) or null",
  "line_items": [
    {
      "item_no": "1",
      "description": "Concise item description",
      "part_number": "Part number or null",
      "manufacturer": "Manufacturer/OEM or null",
      "quantity": "Qty or null",
      "uom": "Unit of measure (EA, Piece, etc.) or null"
    }
  ]
}
PROMPT;

        $userPrompt = "SENDER NAME: {$fromName}\nSENDER EMAIL: {$fromEmail}\nSUBJECT: {$subject}\n\nEMAIL BODY:\n{$bodyText}";

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(20)->post('https://api.openai.com/v1/chat/completions', [
                'model' => $this->model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => 0.1,
            ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');
                $decoded = json_decode($content, true);

                if (is_array($decoded)) {
                    Log::info("OpenAI BI Manager Extraction Successful. Classification: " . (!empty($decoded['is_shipment_lead']) ? 'BUSINESS INTERACTION' : 'NON-BUSINESS EMAIL'));
                    return $decoded;
                }
            } else {
                Log::warning("OpenAI API response error: " . $response->body());
            }
        } catch (\Exception $e) {
            Log::error("OpenAI BI Manager Extraction Exception: " . $e->getMessage());
        }

        return null;
    }
}
