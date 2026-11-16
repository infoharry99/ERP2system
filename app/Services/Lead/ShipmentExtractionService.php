<?php

namespace App\Services\Lead;

use App\Models\ShipmentLead\Lead;

class ShipmentExtractionService
{
    /**
     * Extract BI Manager RFQ, Quotation, Order Confirmation, and Order Update fields
     * from email subject and body content.
     */
    public function extract(string $subject, string $bodyText, ?string $fromName = null, ?string $fromEmail = null, string $direction = 'incoming'): array
    {
        $content = $subject . "\n" . $bodyText;

        $lineItems = $this->extractLineItems($bodyText);
        $manufacturers = $this->extractManufacturers($content, $lineItems);
        $partNumbers = $this->extractPartNumbers($content, $lineItems);

        $data = [
            'stage' => Lead::detectBusinessStage($subject, $bodyText, $direction),
            'incoterms' => $this->extractIncoterms($content),
            'shipment_type' => $this->extractCategory($content),
            'rfq_reference' => $this->extractRfqReference($content),
            'po_number' => $this->extractPoNumber($content),
            'so_number' => $this->extractSoNumber($content),
            'project_name' => $this->extractProjectName($content),
            'closing_date' => $this->extractClosingDate($content),
            'delivery_location' => $this->extractDeliveryLocation($content),
            'lead_time' => $this->extractLeadTime($content),
            'payment_terms' => $this->extractPaymentTerms($content),
            'manufacturer' => $manufacturers,
            'part_number' => $partNumbers,
            'line_items' => $lineItems,
            'line_items_count' => count($lineItems),
            'mandatory_requirements' => $this->extractMandatoryRequirements($content),
            'quoted_amount' => $this->extractQuotedAmount($content),
            'order_update_status' => $this->extractOrderUpdateStatus($content),
            'origin' => $this->extractOrigin($content),
            'destination' => $this->extractDeliveryLocation($content) ?? $this->extractDestination($content),
            'commodity' => $this->extractPrimaryProductSummary($lineItems, $subject),
            'weight' => $this->extractWeight($content),
            'dimensions' => $this->extractDimensions($content),
            'quantity' => $this->extractTotalQuantitySummary($lineItems, $content),
            'customer_name' => $this->extractCustomerName($content, $fromName),
            'customer_phone' => $this->extractCustomerPhone($content),
            'company_name' => $this->extractCompanyName($content, $fromName, $fromEmail),
        ];

        $data['ai_summary'] = $this->generateSummary($data, $subject);

        return $data;
    }

    /**
     * Classify procurement/product category.
     */
    protected function extractCategory(string $content): string
    {
        if (preg_match('/\b(manual\s+call\s+point|fire\s+alarm|smoke\s+detector|flashscan|break\s+glass|safety\s+valve|ppe)\b/i', $content)) {
            return 'safety_fire';
        }
        if (preg_match('/\b(txmtr|transmitter|pt\s*100|rtd|4-20ma|thermocouple|pressure\s+gauge|flow\s+meter|sensor|plc)\b/i', $content)) {
            return 'instrumentation';
        }
        if (preg_match('/\b(terminal\s*block|block,\s*terminal|din\s+rail|circuit\s+breaker|breaker,\s*circuit|electrical\s+assemble|terminal\s+box|iec\s+terminal|phoenix|abb|switchgear|contactor|relay|cable|415\s*v|460\s*volt|500\s*v|800\s*v)\b/i', $content)) {
            return 'electrical';
        }
        if (preg_match('/\b(bearing|sleeve|centrifugal\s+pump|pump|shaft|impeller|gearbox|seal|valve|flange|motor|astm)\b/i', $content)) {
            return 'mechanical';
        }
        if (preg_match('/\b(spare\s+parts|oem|part\s+no|part\s+number|mfr\s+part|suppl\s+part)\b/i', $content)) {
            return 'industrial_spares';
        }
        if (preg_match('/\b(freight|shipping|delivery\s+only|calibration|maintenance|installation)\b/i', $content)) {
            return 'services';
        }
        return 'general';
    }

    protected function extractIncoterms(string $content): ?string
    {
        if (preg_match_all('/\b(EXW|EX[\s\-]?W(?:ORKS)?|DDP|FOB|CIF|DAP|CFR|FCA|DTP|CIP|CPT)\b/i', $content, $matches)) {
            $terms = [];
            foreach ($matches[1] as $raw) {
                $val = strtoupper(trim($raw));
                if (str_starts_with($val, 'EX')) {
                    $val = 'EXW';
                }
                if (!in_array($val, $terms, true)) {
                    $terms[] = $val;
                }
            }
            return implode(', ', $terms);
        }
        return null;
    }

    protected function extractRfqReference(string $content): ?string
    {
        if (preg_match('/\b(RFQ[\-_][A-Z0-9\-\/]{2,30}|QGLT\d{4,12})\b/i', $content, $m)) {
            return strtoupper(trim($m[1]));
        }
        if (preg_match('/\b(?:RFQ\s*(?:No\.?|Number|Ref(?:erence)?|#)?\s*[:\-]\s*([A-Z0-9\-\/]{3,40}))/i', $content, $m)) {
            return strtoupper(trim($m[1]));
        }
        return null;
    }

    protected function extractPoNumber(string $content): ?string
    {
        if (preg_match('/\b(PO[\-_][A-Z0-9\-\/]{2,30})\b/i', $content, $m)) {
            return strtoupper(trim($m[1]));
        }
        if (preg_match('/\b(?:Purchase\s+Order|P\.?O\.?)\s*(?:No\.?|Number|Ref|#)?\s*[:\-]\s*([A-Z0-9\-\/]{3,40})/i', $content, $m)) {
            return strtoupper(trim($m[1]));
        }
        return null;
    }

    protected function extractSoNumber(string $content): ?string
    {
        if (preg_match('/\b(SO[\-_][A-Z0-9\-\/]{2,30})\b/i', $content, $m)) {
            return strtoupper(trim($m[1]));
        }
        if (preg_match('/\b(?:Sales\s+Order|S\.?O\.?)\s*(?:No\.?|Number|Ref|#)?\s*[:\-]\s*([A-Z0-9\-\/]{3,40})/i', $content, $m)) {
            return strtoupper(trim($m[1]));
        }
        return null;
    }

    protected function extractProjectName(string $content): ?string
    {
        if (preg_match('/\bPROJECT\s*:\s*([^\r\n]+)/i', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractClosingDate(string $content): ?string
    {
        if (preg_match('/(?:closing\s+date|deadline|offer\s+(?:before|by)|quote\s+by|quotation\s+by)\s*[:\-]?\s*([0-9]{1,2}[\.\-\/][0-9]{1,2}[\.\-\/][0-9]{2,4}|ASAP|[A-Za-z]+\s+\d{1,2},?\s+\d{4})/i', $content, $m)) {
            return trim($m[1], " \t\n\r\0\x0B.");
        }
        return null;
    }

    protected function extractDeliveryLocation(string $content): ?string
    {
        if (preg_match('/delivery\s+(?:cost\s+)?to\s+([A-Za-z][A-Za-z\s,]{1,40}?)(?=[,\.\r\n]|manufacturer|part\s+number|estimated|and\s+your|$)/i', $content, $m)) {
            $loc = trim($m[1]);
            if (strlen($loc) >= 2 && strlen($loc) <= 45) {
                return $loc;
            }
        }
        if (preg_match('/(?:Delivery\s+(?:Location|Address|Destination)|Ship\s+to)\s*:\s*([^\r\n]+)/i', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractLeadTime(string $content): ?string
    {
        if (preg_match('/(?:lead\s+time|delivery\s+time)\s*:\s*([^\r\n]+)/i', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractPaymentTerms(string $content): ?string
    {
        if (preg_match('/payment\s+terms(?:\s+and\s+conditions)?\s*:\s*([^\r\n]+)/i', $content, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/\b(Net\s+\d+\s*(?:days)?|100%\s+in\s+advance|advance\s+payment|LC\s+at\s+sight)\b/i', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractQuotedAmount(string $content): ?string
    {
        if (preg_match('/(?:Total\s+(?:Price|Amount|Quote|Value)|Grand\s+Total|Quoted\s+Price)\s*[:\-]\s*([£$€]?\s*[\d,]+(?:\.\d{1,2})?\s*(?:GBP|USD|EUR)?)/i', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractOrderUpdateStatus(string $content): ?string
    {
        if (preg_match('/\b(delivered|goods\s+received)\b/i', $content)) {
            return 'delivered';
        }
        if (preg_match('/\b(dispatched|shipped|in\s+transit|tracking\s+number|waybill|awb)\b/i', $content)) {
            return 'dispatched';
        }
        if (preg_match('/\b(payment\s+received|payment\s+confirmation|remittance|paid)\b/i', $content)) {
            return 'paid';
        }
        if (preg_match('/\b(payment\s+pending|payment\s+advice|invoice\s+attached)\b/i', $content)) {
            return 'payment_pending';
        }
        if (preg_match('/\b(order\s+processing|in\s+production|ready\s+for\s+dispatch)\b/i', $content)) {
            return 'processing';
        }
        return null;
    }

    /**
     * Parse structured line items from RFQ/Quotation/Order tables.
     *
     * @return array<int, array<string, string|null>>
     */
    public function extractLineItems(string $bodyText): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $bodyText);
        if (!$lines) {
            return [];
        }

        $items = [];
        $inTable = false;
        $currentItem = null;

        $flushCurrent = function () use (&$currentItem, &$items) {
            if ($currentItem === null) {
                return;
            }
            $desc = trim(implode("\n", $currentItem['desc_lines']));
            if ($desc === '' && empty($currentItem['quantity'])) {
                $currentItem = null;
                return;
            }
            $items[] = [
                'item_no' => $currentItem['item_no'],
                'description' => $this->summarizeItemDescription($desc),
                'raw_description' => $desc,
                'part_number' => $this->extractSinglePartNumber($desc),
                'manufacturer' => $this->extractSingleManufacturer($desc),
                'quantity' => $currentItem['quantity'],
                'uom' => $currentItem['uom'],
            ];
            $currentItem = null;
        };

        $lineCount = count($lines);
        for ($i = 0; $i < $lineCount; $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }

            // Stop parsing table when reaching closing salutation / mandatory details / footer
            if ($inTable && preg_match('/^(Should you require|Please find attached|Please fill in and include|Kind regards|Warm regards|Best regards|Thanks)/i', $line)) {
                $flushCurrent();
                break;
            }

            // Detect start of item table headers
            if (!$inTable && preg_match('/^(Line\s*item|SL\.?\s*No|ITEM)$/i', $line)) {
                $inTable = true;
                continue;
            }

            // Skip header column labels right after table start
            if ($inTable && $currentItem === null && preg_match('/^(Description|Long\s*Text|UOM|Quantity|QTY)$/i', $line)) {
                continue;
            }

            if (!$inTable) {
                continue;
            }

            // Check if this line is an item index number (e.g. "1", "2", "01", "02")
            if (preg_match('/^(0?\d{1,2})$/', $line, $m)) {
                // Distinguish quantity-only line (like "01" after "[EA / Each]") from next SL. No
                if ($currentItem !== null && $currentItem['expecting_qty']) {
                    $currentItem['quantity'] = ltrim($m[1], '0') ?: $m[1];
                    $currentItem['expecting_qty'] = false;
                    continue;
                }

                $flushCurrent();
                $currentItem = [
                    'item_no' => ltrim($m[1], '0') ?: $m[1],
                    'desc_lines' => [],
                    'quantity' => null,
                    'uom' => null,
                    'expecting_qty' => false,
                ];
                continue;
            }

            if ($currentItem === null) {
                continue;
            }

            // Match standalone quantity + UOM line, e.g. "2 piece", "100 Piece", "1 EA", "10 EA"
            if (preg_match('/^(\d+(?:\.\d+)?)\s+(piece|pieces|pcs|pc|ea|each|set|sets|unit|units|nos|kg|kgs|box|boxes|pack|packs)$/i', $line, $m)) {
                $currentItem['quantity'] = $m[1];
                $currentItem['uom'] = strtoupper($m[2]) === 'EA' ? 'EA' : ucfirst(strtolower($m[2]));
                continue;
            }

            // Match standalone UOM line like "[EA / Each]" or "EA" (as in Sample 5)
            if (preg_match('/^\[?\s*(EA|Each|PCS|Piece|Pieces|Set|Unit)\s*(?:\/\s*[A-Za-z]+)?\s*\]?$/i', $line, $m)) {
                $currentItem['uom'] = strtoupper($m[1]);
                $currentItem['expecting_qty'] = true;
                continue;
            }

            $currentItem['desc_lines'][] = $line;
        }

        $flushCurrent();

        return $items;
    }

    protected function summarizeItemDescription(string $desc): string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $desc)), fn($l) => $l !== '' && $l !== ';:'));
        if (empty($lines)) {
            return '';
        }
        $first = rtrim($lines[0], ',;:');
        if (strlen($first) < 12 && isset($lines[1])) {
            $first .= ' — ' . rtrim($lines[1], ',;:');
        }
        return mb_strimwidth($first, 0, 140, '...');
    }

    protected function extractSinglePartNumber(string $text): ?string
    {
        $patterns = [
            '/(?:FULL\s+ASSEMBLE\s+PN|Mfr\s+Part\s*#|MANUFACTURER\s+PART\s+NO|SUPPL\s+PART\s+NO|PART\s+NUMBER|PART\s+NO\.?)\s*[:\-]\s*([A-Z0-9\-\+\/\.]+)/i',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $text, $matches)) {
                $parts = array_values(array_unique(array_filter(array_map('trim', $matches[1]))));
                if (!empty($parts)) {
                    return implode(', ', array_slice($parts, 0, 3));
                }
            }
        }
        return null;
    }

    protected function extractSingleManufacturer(string $text): ?string
    {
        if (preg_match('/(?:MANUFACTURER|MANUFACTURE|OEM|SUPPL)\s*:\s*([^\r\n;]+)/i', $text, $m)) {
            $val = trim($m[1], " \t\n\r\0\x0B;,");
            // Stop before inline MANUFACTURER PART NO if on same line
            $val = preg_replace('/,\s*MANUFACTURER\s+PART\s+NO.*/i', '', $val);
            return trim($val, " ,;");
        }
        return null;
    }

    protected function extractManufacturers(string $content, array $lineItems): ?string
    {
        $found = [];
        foreach ($lineItems as $item) {
            if (!empty($item['manufacturer']) && !in_array($item['manufacturer'], $found, true)) {
                $found[] = $item['manufacturer'];
            }
        }
        if (empty($found) && preg_match_all('/(?:MANUFACTURER|MANUFACTURE|OEM|SUPPL)\s*:\s*([^\r\n;]+)/i', $content, $matches)) {
            foreach ($matches[1] as $raw) {
                $val = preg_replace('/,\s*MANUFACTURER\s+PART\s+NO.*/i', '', trim($raw, " ,;"));
                $val = trim($val);
                if ($val !== '' && !in_array($val, $found, true)) {
                    $found[] = $val;
                }
            }
        }
        return !empty($found) ? mb_strimwidth(implode(', ', $found), 0, 220, '...') : null;
    }

    protected function extractPartNumbers(string $content, array $lineItems): ?string
    {
        $found = [];
        foreach ($lineItems as $item) {
            if (!empty($item['part_number'])) {
                foreach (explode(',', $item['part_number']) as $pn) {
                    $pn = trim($pn);
                    if ($pn !== '' && !in_array($pn, $found, true)) {
                        $found[] = $pn;
                    }
                }
            }
        }
        if (empty($found) && preg_match_all('/(?:FULL\s+ASSEMBLE\s+PN|Mfr\s+Part\s*#|MANUFACTURER\s+PART\s+NO|SUPPL\s+PART\s+NO|PART\s+NUMBER|PART\s+NO\.?)\s*[:\-]\s*([A-Z0-9\-\+\/\.]+)/i', $content, $matches)) {
            foreach ($matches[1] as $pn) {
                $pn = trim($pn);
                if ($pn !== '' && !in_array($pn, $found, true)) {
                    $found[] = $pn;
                }
            }
        }
        return !empty($found) ? mb_strimwidth(implode(', ', $found), 0, 220, '...') : null;
    }

    protected function extractMandatoryRequirements(string $content): ?string
    {
        $reqs = [];
        $checks = [
            'Certificate of Conformity' => '/certificate\s+of\s+conformity/i',
            'Technical Datasheets & Drawings' => '/data\s*sheets?|drawings?/i',
            'Country of Origin' => '/country\s+of\s+origin/i',
            'Warranty Info' => '/warranty/i',
            'Lead Time' => '/lead\s+time/i',
            'Delivery Cost' => '/delivery\s+cost/i',
            'Shipping Weight & Dimensions' => '/weight\s*(?:&|and)\s*dimensions/i',
            'Payment Terms' => '/payment\s+terms/i',
        ];
        foreach ($checks as $label => $regex) {
            if (preg_match($regex, $content)) {
                $reqs[] = $label;
            }
        }
        return !empty($reqs) ? implode(', ', $reqs) : null;
    }

    protected function extractPrimaryProductSummary(array $lineItems, string $subject): ?string
    {
        if (!empty($lineItems)) {
            $first = $lineItems[0]['description'] ?? '';
            if (count($lineItems) > 1) {
                return $first . ' (+' . (count($lineItems) - 1) . ' more items)';
            }
            return $first;
        }
        return $this->cleanShortText($subject, 100);
    }

    protected function extractTotalQuantitySummary(array $lineItems, string $content): ?string
    {
        if (!empty($lineItems)) {
            $parts = [];
            foreach (array_slice($lineItems, 0, 3) as $item) {
                if (!empty($item['quantity'])) {
                    $parts[] = trim($item['quantity'] . ' ' . ($item['uom'] ?? ''));
                }
            }
            if (!empty($parts)) {
                $suffix = count($lineItems) > 3 ? ' (+' . (count($lineItems) - 3) . ' lines)' : '';
                return implode(', ', $parts) . $suffix;
            }
        }
        if (preg_match('/(\d+\s*(?:piece|pieces|pcs|ea|each|units|sets))/i', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractOrigin(string $content): ?string
    {
        if (preg_match('/(?:Origin|Country\s+of\s+Origin|POL|AOL)\s*:\s*([^\r\n]+)/i', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractDestination(string $content): ?string
    {
        if (preg_match('/(?:Destination|POD|AOD|Port\s+of\s+Delivery)\s*:\s*([^\r\n]+)/i', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractWeight(string $content): ?string
    {
        if (preg_match('/(?:Gross weight|Packed weight|Shipping weight|Weight)\s*:\s*([^\r\n]+)/i', $content, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/(\d+(?:\.\d+)?\s*(?:MT|kg|kgs|ton|tonnes))\b/i', $content, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    protected function extractDimensions(string $content): ?string
    {
        if (preg_match('/(?:DIMENSIONS|SIZE)\s*:\s*([^\r\n]+)/i', $content, $m)) {
            return mb_strimwidth(trim($m[1]), 0, 120, '...');
        }
        return null;
    }

    protected function extractCustomerName(string $content, ?string $fromName = null): string
    {
        if (preg_match('/(?:Kind\s+regards|Warm\s+regards|Best\s+regards|Regards|Thanks),?\s*(?:\r?\n)+(?:ISO\s+\d+\s+ACCREDITED\s*(?:\r?\n)+)?([A-Z][A-Za-z\.\s]{2,40})(?:\r?\n|$)/i', $content, $m)) {
            $name = trim($m[1]);
            if (strlen($name) > 2 && !preg_match('/^(Team|Commercial|Partner|Sir|All|Pearlcon|ISO)/i', $name)) {
                return $name;
            }
        }
        if (!empty($fromName)) {
            return $fromName;
        }
        return 'Unknown Contact';
    }

    protected function extractCustomerPhone(string $content): ?string
    {
        if (preg_match('/(?:Phone|Tel|Mobile|Call|T)\s*[:\.\s]*\s*(\+?\d[\d\s\-\(\)]{7,20}\d)/i', $content, $m)) {
            return trim(preg_replace('/\s+/', ' ', $m[1]));
        }
        return null;
    }

    protected function extractCompanyName(string $content, ?string $fromName = null, ?string $fromEmail = null): ?string
    {
        if (preg_match('/^([A-Z0-9][A-Za-z0-9\s\.\,\'&-]{2,55}\s+(?:Ltd|Limited|S\.R\.L\.|AG|A\/S|S\.A\.|NV|GmbH|Inc|LLC|Corp|Co\.))$/mi', $content, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/([A-Z0-9][A-Za-z0-9\s\.\,\'&-]{2,50}\s+(?:Ltd|Limited|LLC|GmbH|Inc|Corp))\b/i', $content, $m)) {
            return trim($m[1]);
        }
        if (!empty($fromEmail) && str_contains($fromEmail, '@')) {
            $domain = explode('@', $fromEmail)[1] ?? '';
            $parts = explode('.', $domain);
            if (count($parts) > 1 && !in_array($parts[0], ['gmail', 'yahoo', 'hotmail', 'outlook', 'icloud', 'protonmail'])) {
                return ucfirst($parts[0]);
            }
        }
        return null;
    }

    protected function generateSummary(array $data, string $subject): string
    {
        $stageMeta = Lead::STAGES[$data['stage'] ?? Lead::STAGE_RFQ] ?? Lead::STAGES[Lead::STAGE_RFQ];
        $categoryLabel = Lead::CATEGORIES[$data['shipment_type'] ?? 'general'] ?? 'General Procurement';
        $lineCount = (int) ($data['line_items_count'] ?? 0);

        $lines = [];
        $lineSummary = $lineCount > 0 ? "{$lineCount} line item(s)" : ($data['commodity'] ? $this->cleanShortText($data['commodity'], 60) : $this->cleanShortText($subject, 60));
        $lines[] = "• {$stageMeta['short']} ({$categoryLabel}): {$lineSummary}";

        $mfgParts = [];
        if (!empty($data['manufacturer'])) {
            $mfgParts[] = "OEM/Mfr: " . $this->cleanShortText($data['manufacturer'], 55);
        }
        if (!empty($data['part_number'])) {
            $mfgParts[] = "Part #: " . $this->cleanShortText($data['part_number'], 60);
        }
        if (!empty($mfgParts)) {
            $lines[] = "• " . implode(" | ", $mfgParts);
        }

        $terms = [];
        if (!empty($data['closing_date'])) {
            $terms[] = "Closing: {$data['closing_date']}";
        }
        if (!empty($data['delivery_location'])) {
            $terms[] = "Delivery: {$data['delivery_location']}";
        }
        if (!empty($data['incoterms'])) {
            $terms[] = "Terms: {$data['incoterms']}";
        }
        if (!empty($data['po_number'])) {
            $terms[] = "PO: {$data['po_number']}";
        }
        if (!empty($data['so_number'])) {
            $terms[] = "SO: {$data['so_number']}";
        }
        if (!empty($terms)) {
            $lines[] = "• " . implode(" | ", $terms);
        }

        return implode("\n", $lines);
    }

    protected function cleanShortText(?string $str, int $limit = 60): string
    {
        if (empty($str)) {
            return '';
        }
        $text = html_entity_decode(strip_tags($str), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/(Kind regards|Warm regards|Best Regards|Thanks|Subject:|From:|Cc:|To:|Phone:|Email:).*/is', '', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        if (strlen($text) > $limit) {
            $text = substr($text, 0, $limit) . '...';
        }
        return $text;
    }
}
