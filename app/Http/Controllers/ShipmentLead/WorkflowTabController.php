<?php

namespace App\Http\Controllers\ShipmentLead;

use App\Http\Controllers\Controller;
use App\Models\ShipmentLead\Email;
use App\Models\ShipmentLead\Lead;
use App\Models\ShipmentLead\WorkflowTab;
use App\Models\ShipmentLead\WorkflowTabKeyword;
use App\Services\Lead\LeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WorkflowTabController extends Controller
{
    protected LeadService $leadService;

    public function __construct(LeadService $leadService)
    {
        $this->leadService = $leadService;
    }

    /**
     * Add a new subject filter word or phrase to a workflow tab.
     */
    public function storeKeyword(Request $request, $tabId)
    {
        $tab = WorkflowTab::findOrFail($tabId);

        $request->validate([
            'keyword' => 'required|string|max:255',
        ]);

        $cleanKeyword = trim((string) $request->input('keyword'));
        if (mb_strlen($cleanKeyword) < 2) {
            return back()->withErrors(['keyword' => 'Please enter a word or phrase with at least 2 characters.'])->withInput();
        }

        $exists = WorkflowTabKeyword::where('workflow_tab_id', $tab->id)
            ->whereRaw('LOWER(keyword) = ?', [mb_strtolower($cleanKeyword)])
            ->exists();

        if ($exists) {
            return back()->withErrors(['keyword' => "'{$cleanKeyword}' is already in the {$tab->name} filter list."])->withInput();
        }

        WorkflowTabKeyword::create([
            'workflow_tab_id' => $tab->id,
            'keyword' => $cleanKeyword,
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        $imported = $this->scanExistingEmailsForKeywords([$cleanKeyword]);

        $msg = "Added '{$cleanKeyword}' to {$tab->name} subject filter.";
        if ($imported > 0) {
            $msg .= " Matched and imported {$imported} existing email(s).";
        }

        return redirect()
            ->route('shipment-leads.leads.index', ['tab' => $tab->slug])
            ->with('success', $msg);
    }

    /**
     * Toggle active/inactive status of a tab keyword.
     */
    public function toggleKeyword($id)
    {
        $kw = WorkflowTabKeyword::with('tab')->findOrFail($id);
        $kw->is_active = !$kw->is_active;
        $kw->save();

        $state = $kw->is_active ? 'enabled' : 'paused';

        return redirect()
            ->route('shipment-leads.leads.index', ['tab' => $kw->tab->slug])
            ->with('success', "Filter '{$kw->keyword}' {$state}.");
    }

    /**
     * Remove a keyword/phrase from a workflow tab.
     */
    public function destroyKeyword($id)
    {
        $kw = WorkflowTabKeyword::with('tab')->findOrFail($id);
        $tabSlug = $kw->tab->slug;
        $word = $kw->keyword;
        $kw->delete();

        return redirect()
            ->route('shipment-leads.leads.index', ['tab' => $tabSlug])
            ->with('success', "Removed '{$word}' from subject filter.");
    }

    /**
     * Re-scan already synced emails for all active keywords of a tab.
     */
    public function rescan($tabId)
    {
        $tab = WorkflowTab::with('activeKeywords')->findOrFail($tabId);
        $keywords = $tab->activeKeywords->pluck('keyword')->all();
        $imported = $this->scanExistingEmailsForKeywords($keywords);

        return redirect()
            ->route('shipment-leads.leads.index', ['tab' => $tab->slug])
            ->with('success', "Re-scanned synced emails for {$tab->name}. Imported {$imported} new matching email(s).");
    }

    /**
     * Scan existing emails that do not yet have a Lead and import those matching any keyword.
     */
    protected function scanExistingEmailsForKeywords(array $keywords): int
    {
        if (empty($keywords)) {
            return 0;
        }

        $imported = 0;
        $existingLeadEmailIds = Lead::pluck('email_id')->filter()->all();

        $emails = Email::query()
            ->when(!empty($existingLeadEmailIds), fn ($q) => $q->whereNotIn('id', $existingLeadEmailIds))
            ->get();

        foreach ($emails as $email) {
            $subject = (string) ($email->subject ?? '');
            $matched = false;
            foreach ($keywords as $kw) {
                if (WorkflowTab::subjectMatchesKeyword($subject, $kw)) {
                    $matched = true;
                    break;
                }
            }

            if ($matched) {
                $lead = $this->leadService->createLeadFromEmail($email);
                if ($lead) {
                    $imported++;
                }
            }
        }

        return $imported;
    }
}
