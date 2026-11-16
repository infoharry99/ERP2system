<?php

namespace App\Services\Email;

use App\Models\ShipmentLead\Email;
use App\Models\ShipmentLead\Lead;
use Illuminate\Support\Facades\Log;

class ReplyDetectionService
{
    protected const STAGE_ORDER = [
        Lead::STAGE_RFQ => 1,
        Lead::STAGE_QUOTATION_SHARING => 2,
        Lead::STAGE_QUOTATION_APPROVAL => 3,
        Lead::STAGE_ORDER_CONFIRMATION => 4,
        Lead::STAGE_ORDER_UPDATES => 5,
    ];

    public function processOutgoingReply(Email $outgoingEmail): bool
    {
        if ($outgoingEmail->direction !== 'outgoing') {
            return false;
        }

        $matchedLead = null;

        $resolveLeadFromIncoming = function (?Email $incomingEmail): ?Lead {
            if (!$incomingEmail) {
                return null;
            }
            if ($incomingEmail->lead) {
                return $incomingEmail->lead;
            }
            $norm = $this->normalizeSubject($incomingEmail->subject);
            $sender = strtolower(trim((string) $incomingEmail->from_email));
            if ($norm !== '') {
                $bySubject = Lead::get()->first(function ($lead) use ($norm) {
                    return $this->normalizeSubject($lead->email_subject) === $norm;
                });
                if ($bySubject) {
                    return $bySubject;
                }
            }
            if ($sender !== '' && preg_match('/\b(RFQ[\-_][A-Z0-9\-\/]{2,30}|QGLT\d{4,12})\b/i', (string) $incomingEmail->subject, $m)) {
                $ref = strtoupper(trim($m[1]));
                return Lead::whereRaw('LOWER(customer_email) = ?', [$sender])
                    ->where('rfq_reference', $ref)
                    ->first();
            }
            return null;
        };

        // 1. Primary Match: In-Reply-To header
        if (!empty($outgoingEmail->in_reply_to)) {
            $inReplyTo = trim($outgoingEmail->in_reply_to, '<> ');
            $incomingEmail = Email::where('direction', 'incoming')
                ->where(function ($q) use ($inReplyTo) {
                    $q->where('message_id', $inReplyTo)
                      ->orWhere('message_id', '<' . $inReplyTo . '>');
                })->first();

            $matchedLead = $resolveLeadFromIncoming($incomingEmail);
        }

        // 2. Secondary Match: References header
        if (!$matchedLead && !empty($outgoingEmail->references)) {
            $refTokens = preg_split('/\s+/', $outgoingEmail->references);
            foreach ($refTokens as $token) {
                $cleanToken = trim($token, '<> ');
                if (empty($cleanToken)) {
                    continue;
                }

                $incomingEmail = Email::where('direction', 'incoming')
                    ->where(function ($q) use ($cleanToken) {
                        $q->where('message_id', $cleanToken)
                          ->orWhere('message_id', '<' . $cleanToken . '>');
                    })->first();

                $matchedLead = $resolveLeadFromIncoming($incomingEmail);
                if ($matchedLead) {
                    break;
                }
            }
        }

        // 3. Fallback Match: Recipient Email + Normalized Subject or RFQ Reference
        if (!$matchedLead && !empty($outgoingEmail->to_email)) {
            $targetEmail = strtolower(trim($outgoingEmail->to_email));
            $normSubject = $this->normalizeSubject($outgoingEmail->subject);

            $candidates = Lead::whereRaw('LOWER(customer_email) = ?', [$targetEmail])->get();
            $matchedLead = $candidates->first(function ($lead) use ($normSubject) {
                return $this->normalizeSubject($lead->email_subject) === $normSubject;
            });

            if (!$matchedLead && preg_match('/\b(RFQ[\-_][A-Z0-9\-\/]{2,30}|QGLT\d{4,12})\b/i', (string) $outgoingEmail->subject, $m)) {
                $ref = strtoupper(trim($m[1]));
                $matchedLead = $candidates->first(fn($lead) => strtoupper((string) $lead->rfq_reference) === $ref);
            }
        }

        if ($matchedLead) {
            $bodyText = $outgoingEmail->body_text ?: strip_tags($outgoingEmail->body_html ?? '');
            $outgoingStage = Lead::detectBusinessStage($outgoingEmail->subject, $bodyText, 'outgoing');
            $currentStage = Lead::normalizeStageKey($matchedLead->lead_status);

            $currentRank = self::STAGE_ORDER[$currentStage] ?? 0;
            $outgoingRank = self::STAGE_ORDER[$outgoingStage] ?? 0;

            $newLeadStatus = ($outgoingRank > $currentRank) ? $outgoingStage : $currentStage;

            // Default outgoing reply to an RFQ advances at least to Quotation Sharing when offering a quote
            if ($currentStage === Lead::STAGE_RFQ && $outgoingStage === Lead::STAGE_RFQ) {
                $newLeadStatus = Lead::STAGE_QUOTATION_SHARING;
            }

            $updateData = [
                'reply_status' => 'replied',
                'replied_at' => $outgoingEmail->sent_at ?: $outgoingEmail->created_at,
                'replied_by_email_account_id' => $outgoingEmail->email_account_id,
                'reply_message_id' => $outgoingEmail->message_id,
                'lead_status' => $newLeadStatus,
            ];

            if (!empty($outgoingEmail->subject) && $outgoingRank >= $currentRank) {
                $updateData['email_subject'] = $outgoingEmail->subject;
            }

            $matchedLead->update($updateData);

            Log::info("Detected Outgoing Reply for BI Lead ID #{$matchedLead->id} -> Stage: {$newLeadStatus}");
            return true;
        }

        return false;
    }

    public function normalizeSubject(?string $subject): string
    {
        return \App\Services\Lead\LeadService::normalizeSubject($subject);
    }
}
