<?php

namespace App\Models\ShipmentLead;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasFactory;

    protected $table = 'shipment_leads';

    public const STAGE_RFQ = 'rfq';
    public const STAGE_QUOTATION_SHARING = 'quotation_sharing';
    public const STAGE_QUOTATION_APPROVAL = 'quotation_approval';
    public const STAGE_ORDER_CONFIRMATION = 'order_confirmation';
    public const STAGE_ORDER_UPDATES = 'order_updates';

    public const STAGES = [
        self::STAGE_RFQ => [
            'label' => 'RFQ (Request for Quotation)',
            'short' => 'RFQ',
            'description' => 'Email requesting product/service pricing from buyers or sent to suppliers.',
            'icon' => 'fa-file-circle-question',
            'color' => '#0284c7',
            'bg' => '#e0f2fe',
            'border' => '#bae6fd',
        ],
        self::STAGE_QUOTATION_SHARING => [
            'label' => 'Quotation Sharing',
            'short' => 'Quotation Sharing',
            'description' => 'Sending quotations and price offers to customers or comparing vendor quotes.',
            'icon' => 'fa-file-invoice-dollar',
            'color' => '#d97706',
            'bg' => '#fef3c7',
            'border' => '#fde68a',
        ],
        self::STAGE_QUOTATION_APPROVAL => [
            'label' => 'Quotation Approval',
            'short' => 'Quotation Approval',
            'description' => 'Confirmation of quotation acceptance and approval to proceed.',
            'icon' => 'fa-thumbs-up',
            'color' => '#059669',
            'bg' => '#d1fae5',
            'border' => '#a7f3d0',
        ],
        self::STAGE_ORDER_CONFIRMATION => [
            'label' => 'Final Order Confirmation',
            'short' => 'Order Confirmation (PO/SO)',
            'description' => 'Purchase Order (PO) sent to suppliers & Sales Order (SO) sent to customers.',
            'icon' => 'fa-file-signature',
            'color' => '#7c3aed',
            'bg' => '#ede9fe',
            'border' => '#c4b5fd',
        ],
        self::STAGE_ORDER_UPDATES => [
            'label' => 'Order Updates',
            'short' => 'Order Updates',
            'description' => 'Order processing, dispatch, delivery, and payment-related emails.',
            'icon' => 'fa-truck-fast',
            'color' => '#0f766e',
            'bg' => '#ccfbf1',
            'border' => '#99f6e4',
        ],
    ];

    public const CATEGORIES = [
        'electrical' => 'Electrical & Automation',
        'mechanical' => 'Mechanical & Rotating',
        'instrumentation' => 'Instrumentation & Control',
        'safety_fire' => 'Safety & Fire Systems',
        'industrial_spares' => 'Industrial Spare Parts',
        'services' => 'Services & Logistics',
        'general' => 'General Procurement',
    ];

    protected $fillable = [
        'email_id',
        'email_account_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'company_name',
        'email_subject',
        'rfq_reference',
        'po_number',
        'so_number',
        'project_name',
        'closing_date',
        'delivery_location',
        'lead_time',
        'payment_terms',
        'manufacturer',
        'part_number',
        'line_items',
        'line_items_count',
        'mandatory_requirements',
        'quoted_amount',
        'order_update_status',
        'interaction_role',
        'ai_summary',
        'original_content',
        'received_date',
        'shipment_type',
        'origin',
        'destination',
        'pol',
        'pod',
        'pickup_address',
        'delivery_address',
        'commodity',
        'weight',
        'dimensions',
        'quantity',
        'pallets',
        'container_type',
        'shipment_date',
        'incoterms',
        'lead_status',
        'reply_status',
        'replied_at',
        'replied_by_email_account_id',
        'reply_message_id',
        'assigned_to',
        'is_read',
        'notes',
    ];

    protected $casts = [
        'received_date' => 'datetime',
        'replied_at' => 'datetime',
        'is_read' => 'boolean',
        'line_items' => 'array',
        'line_items_count' => 'integer',
    ];

    public function email()
    {
        return $this->belongsTo(Email::class, 'email_id');
    }

    public function account()
    {
        return $this->belongsTo(EmailAccount::class, 'email_account_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function leadNotes()
    {
        return $this->hasMany(LeadNote::class, 'lead_id')->latest();
    }

    public function vendorQuotes()
    {
        return $this->hasMany(VendorQuote::class, 'lead_id')->orderByDesc('is_selected')->orderBy('id');
    }

    public function repliedByAccount()
    {
        return $this->belongsTo(EmailAccount::class, 'replied_by_email_account_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->shipment_type] ?? match ($this->shipment_type) {
            'sea_fcl' => 'Sea FCL',
            'sea_lcl' => 'Sea LCL',
            'air_freight' => 'Air Freight',
            'road_freight' => 'Road Freight',
            'reefer' => 'Reefer / Cold Chain',
            'express' => 'Express / Courier',
            'unknown', null, '' => 'General Procurement',
            default => ucwords(str_replace('_', ' ', (string) $this->shipment_type)),
        };
    }

    public function getShipmentTypeLabelAttribute(): string
    {
        return $this->category_label;
    }

    public function getWaitingDurationAttribute(): string
    {
        if ($this->reply_status === 'replied' || !$this->received_date) {
            return '-';
        }
        return $this->received_date->diffForHumans();
    }

    /**
     * Normalize legacy or current stage key to one of the 5 BI Manager workflow stages where applicable.
     */
    public static function normalizeStageKey(?string $stage): string
    {
        return match ($stage) {
            'new', 'not_replied' => self::STAGE_RFQ,
            'quotation_sent', 'replied' => self::STAGE_QUOTATION_SHARING,
            'final_lead', 'booked' => self::STAGE_ORDER_CONFIRMATION,
            default => $stage ?: self::STAGE_RFQ,
        };
    }

    /**
     * Classify an email (subject + body + direction) into one of the 5 BI Manager workflow stages:
     * 1. rfq                  - RFQ (Request for Quotation)
     * 2. quotation_sharing    - Quotation Sharing (sending/sharing price offers)
     * 3. quotation_approval   - Quotation Approval (confirmation of quotation acceptance)
     * 4. order_confirmation   - Final Order Confirmation (PO to suppliers / SO to customers)
     * 5. order_updates        - Order Updates (processing, dispatch, delivery, payment)
     */
    public static function detectBusinessStage(?string $subject, ?string $bodyText = '', string $direction = 'incoming'): string
    {
        $subject = trim((string) $subject);
        $body = trim((string) $bodyText);
        $combined = $subject . "\n" . $body;

        if ($subject === '' && $body === '') {
            return self::STAGE_RFQ;
        }

        // Check explicit RFQ phrasing first (e.g. Pearlcon buyer RFQs that mention "PO:" inside technical spec lines)
        $isExplicitRfqRequest = (bool) preg_match(
            '/\b(we are in receipt of an enquir|please send us your best prices|provide your offer\s+(?:before|by)|request for quotation|quote\s+request|rfq\s+reference|send\s+us\s+your\s+quote\s+by\s+the\s+deadline)\b/i',
            $combined
        );

        // 5. Order Updates: dispatch, delivery, tracking, order processing, payment advice/confirmation
        if (!$isExplicitRfqRequest && preg_match(
            '/\b(order\s+update|order\s+processing|dispatch(?:ed)?\s*(?:notice|update|confirmation|details)?|ready\s+for\s+dispatch|delivery\s+(?:update|notice|confirmation|note)|tracking\s+(?:number|details|update)|waybill|awb\s*(?:no|number|#)?|payment\s+(?:advice|confirmation|received|receipt|update|processed|completed|status)|remittance\s+advice|invoice\s+(?:paid|settlement|payment)|shipment\s+dispatched|goods\s+dispatched|delivered\s+on)\b/i',
            $combined
        )) {
            return self::STAGE_ORDER_UPDATES;
        }

        // 4. Final Order Confirmation: PO sent to suppliers / SO sent to customers (or legacy QGLT+GLT)
        $hasQglt = (bool) preg_match('/(?<![A-Za-z0-9])QGLT/i', $subject);
        $hasGlt  = (bool) preg_match('/(?<![A-Za-z0-9])GLT(?![\-_]?EXO)/i', $subject);
        if ($hasQglt && $hasGlt) {
            return self::STAGE_ORDER_CONFIRMATION;
        }

        if (!$isExplicitRfqRequest && preg_match(
            '/\b(final\s+order\s+confirmation|purchase\s+order\s+(?:confirmation|attached|issued|no\.?|number|#)?|sales\s+order\s+(?:confirmation|attached|issued|no\.?|number|#)?|po\s+confirmation|so\s+confirmation|official\s+po|confirmed\s+order|please\s+find\s+(?:attached\s+)?(?:our\s+)?(?:purchase\s+order|sales\s+order|\bpo\b|\bso\b))\b/i',
            $combined
        )) {
            return self::STAGE_ORDER_CONFIRMATION;
        }

        // 3. Quotation Approval: confirmation of quotation acceptance
        if (!$isExplicitRfqRequest && preg_match(
            '/\b(quotation\s+(?:is\s+)?approv(?:al|ed)|quote\s+(?:is\s+)?approv(?:al|ed)|quotation\s+accept(?:ance|ed)|quote\s+accept(?:ance|ed)|offer\s+accept(?:ed|ance)|accept(?:ing|ed)?\s+your\s+(?:quotation|quote|offer)|approv(?:ing|ed)\s+your\s+(?:quotation|quote|offer)|proceed\s+with\s+(?:the\s+)?(?:order|quotation|quote)|go\s+ahead\s+with\s+(?:your\s+)?(?:quotation|quote|offer)|confirm(?:ing|ed)?\s+acceptance\s+of\s+(?:your\s+)?(?:quotation|quote))\b/i',
            $combined
        )) {
            return self::STAGE_QUOTATION_APPROVAL;
        }

        // 2. Quotation Sharing: outgoing or shared quotations / price offers
        if ($hasQglt && !$isExplicitRfqRequest) {
            return self::STAGE_QUOTATION_SHARING;
        }

        $hasQuotationOfferSignal = (bool) preg_match(
            '/\b(quotation\s+sharing|please\s+find\s+(?:attached\s+)?(?:our\s+)?(?:best\s+)?(?:quotation|quote|price\s+offer|commercial\s+offer|offer)|our\s+(?:best\s+)?(?:quotation|price\s+offer|commercial\s+proposal)|proforma\s+invoice|price\s+offer\s+for|attached\s+quotation|herewith\s+(?:our\s+)?quotation|quoting\s+(?:as\s+follows|below))\b/i',
            $combined
        );

        if ($hasQuotationOfferSignal && !$isExplicitRfqRequest) {
            return self::STAGE_QUOTATION_SHARING;
        }

        if ($direction === 'outgoing' && preg_match('/\b(quote|quotation|offer|price|pricing|usd|gbp|eur)\b/i', $combined) && !$isExplicitRfqRequest) {
            return self::STAGE_QUOTATION_SHARING;
        }

        // 1. Default: RFQ (Request for Quotation)
        return self::STAGE_RFQ;
    }

    /**
     * Backward-compatible subject-only stage detection.
     */
    public static function detectSubjectStage(?string $subject): string
    {
        return self::detectBusinessStage($subject, '', 'incoming');
    }

    public function getStageMetaAttribute(): array
    {
        if (isset(self::STAGES[$this->lead_status])) {
            return self::STAGES[$this->lead_status];
        }

        $wfTab = WorkflowTab::where('slug', $this->lead_status)->first();
        if ($wfTab) {
            return [
                'label' => $wfTab->name,
                'short' => $wfTab->name,
                'description' => '',
                'icon' => $wfTab->icon ?: 'fa-circle-dot',
                'color' => $wfTab->color ?: '#0284c7',
                'bg' => '#f8fafc',
                'border' => '#cbd5e1',
            ];
        }

        return [
            'label' => ucwords(str_replace('_', ' ', (string) ($this->lead_status ?? 'RFQ'))),
            'short' => ucwords(str_replace('_', ' ', (string) ($this->lead_status ?? 'RFQ'))),
            'description' => '',
            'icon' => 'fa-circle-dot',
            'color' => '#475569',
            'bg' => '#f1f5f9',
            'border' => '#cbd5e1',
        ];
    }

    public function getStageLabelAttribute(): string
    {
        return $this->stage_meta['label'];
    }

    public function getStageShortLabelAttribute(): string
    {
        return $this->stage_meta['short'];
    }

    /**
     * Filter leads whose email_subject matches any of the given workflow tab keywords/phrases.
     */
    public function scopeMatchingTabKeywords($query, array $keywords)
    {
        $cleanKeywords = array_values(array_filter(array_map(fn ($k) => trim((string) $k), $keywords)));

        if (empty($cleanKeywords)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($outer) use ($cleanKeywords) {
            foreach ($cleanKeywords as $kw) {
                $lower = mb_strtolower($kw);
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $lower);

                if (mb_strlen($kw) <= 3 && ctype_alnum($kw)) {
                    $outer->orWhereRaw('LOWER(email_subject) = ?', [$lower])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', [$escaped . ' %'])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', ['% ' . $escaped])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', ['% ' . $escaped . ' %'])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', [$escaped . ':%'])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', ['% ' . $escaped . ':%'])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', [$escaped . '#%'])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', ['% ' . $escaped . '#%'])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', [$escaped . '-%'])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', ['% ' . $escaped . '-%'])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', [$escaped . '/%'])
                        ->orWhereRaw('LOWER(email_subject) LIKE ?', ['% ' . $escaped . '/%']);
                } else {
                    $outer->orWhereRaw('LOWER(email_subject) LIKE ?', ['%' . $escaped . '%']);
                }
            }
        });
    }
}
