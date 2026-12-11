<?php

namespace App\Http\Controllers\ShipmentLead;

use App\Http\Controllers\Controller;
use App\Models\ShipmentLead\Email;
use App\Models\ShipmentLead\EmailAccount;
use App\Models\ShipmentLead\ExcludedDomain;
use App\Models\ShipmentLead\Lead;
use App\Models\ShipmentLead\LeadNote;
use App\Models\ShipmentLead\VendorQuote;
use App\Models\ShipmentLead\WorkflowTab;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $query = Lead::with(['account', 'assignedUser', 'email'])->withCount('vendorQuotes');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('email_subject', 'like', "%{$search}%")
                  ->orWhere('part_number', 'like', "%{$search}%")
                  ->orWhere('manufacturer', 'like', "%{$search}%")
                  ->orWhere('rfq_reference', 'like', "%{$search}%")
                  ->orWhere('po_number', 'like', "%{$search}%")
                  ->orWhere('so_number', 'like', "%{$search}%")
                  ->orWhere('project_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('email_account_id')) {
            $query->where('email_account_id', $request->email_account_id);
        }

        if ($request->filled('reply_status')) {
            $query->where('reply_status', $request->reply_status);
        }

        if ($request->filled('is_read')) {
            if ($request->is_read === 'read' || $request->is_read === '1') {
                $query->where('is_read', true);
            } elseif ($request->is_read === 'unread' || $request->is_read === '0') {
                $query->where('is_read', false);
            }
        }

        $activeTab = null;
        if ($request->filled('tab')) {
            $activeTab = WorkflowTab::with(['keywords', 'activeKeywords'])
                ->where('slug', $request->tab)
                ->first();

            if ($activeTab) {
                $tabKeywords = $activeTab->activeKeywords->pluck('keyword')->all();
                $query->matchingTabKeywords($tabKeywords);
            }
        }

        if ($request->filled('lead_status')) {
            $query->where('lead_status', $request->lead_status);
        }

        if ($request->filled('shipment_type')) {
            $query->where('shipment_type', $request->shipment_type);
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('received_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('received_date', '<=', $request->date_to);
        }

        $sort = $request->input('sort', 'newest');
        switch ($sort) {
            case 'oldest':
                $query->orderBy('received_date', 'asc');
                break;
            case 'replied':
                $query->orderBy('reply_status', 'asc')->orderBy('received_date', 'desc');
                break;
            case 'not_replied':
                $query->orderBy('reply_status', 'desc')->orderBy('received_date', 'desc');
                break;
            default:
                $query->orderBy('received_date', 'desc');
                break;
        }

        $leads = $query->paginate(15)->withQueryString();

        $accounts = EmailAccount::all();
        $users = User::all();
        $stages = Lead::STAGES;
        $categories = Lead::CATEGORIES;

        return view('shipment_leads.leads.index', compact('leads', 'accounts', 'users', 'stages', 'categories', 'activeTab'));
    }

    public function show($id)
    {
        $lead = Lead::with(['email.attachments', 'account', 'assignedUser', 'leadNotes.user', 'repliedByAccount', 'vendorQuotes'])
            ->findOrFail($id);

        $conversation = Email::where('email_account_id', $lead->email_account_id)
            ->where(function ($q) use ($lead) {
                if ($lead->email && $lead->email->thread_id) {
                    $q->where('thread_id', $lead->email->thread_id);
                }
                $q->orWhere('from_email', $lead->customer_email)
                  ->orWhere('to_email', $lead->customer_email);
            })
            ->with('attachments')
            ->orderBy('created_at', 'asc')
            ->get();

        $users = User::all();
        $stages = Lead::STAGES;
        $categories = Lead::CATEGORIES;
        $workflowTabs = WorkflowTab::getSidebarTabs();

        return view('shipment_leads.leads.show', compact('lead', 'conversation', 'users', 'stages', 'categories', 'workflowTabs'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'lead_status' => 'required|string',
        ]);

        $lead = Lead::findOrFail($id);
        $updates = ['lead_status' => $request->lead_status];

        if (in_array($request->lead_status, [
            Lead::STAGE_QUOTATION_SHARING,
            Lead::STAGE_QUOTATION_APPROVAL,
            Lead::STAGE_ORDER_CONFIRMATION,
            Lead::STAGE_ORDER_UPDATES,
            'supplier_quotation',
            'quotation_to_client',
            'client_order',
            'client_order_confirmation',
            'supplier_order',
            'supplier_order_confirmation',
            'supplier_payments',
            'shipment',
            'client_payments',
        ], true)) {
            $updates['reply_status'] = 'replied';
            if (!$lead->replied_at) {
                $updates['replied_at'] = now();
            }
        }

        $lead->update($updates);

        return redirect()->back()->with('success', 'BI Manager stage updated successfully!');
    }

    public function assign(Request $request, $id)
    {
        $request->validate([
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $lead = Lead::findOrFail($id);
        $lead->update(['assigned_to' => $request->assigned_to]);

        return redirect()->back()->with('success', 'RFQ owner updated!');
    }

    public function addNote(Request $request, $id)
    {
        $request->validate([
            'note' => 'required|string|max:2000',
        ]);

        $lead = Lead::findOrFail($id);

        LeadNote::create([
            'lead_id' => $lead->id,
            'user_id' => Auth::id(),
            'note' => $request->note,
        ]);

        return redirect()->back()->with('success', 'Internal note added!');
    }

    public function updateExtracted(Request $request, $id)
    {
        $lead = Lead::findOrFail($id);
        $lead->update($request->only([
            'customer_name', 'customer_phone', 'company_name',
            'shipment_type', 'rfq_reference', 'po_number', 'so_number',
            'project_name', 'closing_date', 'delivery_location', 'lead_time',
            'payment_terms', 'manufacturer', 'part_number', 'quantity',
            'incoterms', 'quoted_amount', 'order_update_status', 'mandatory_requirements',
            'delivery_address', 'weight', 'dimensions',
        ]));

        return redirect()->back()->with('success', 'RFQ & order specifications updated!');
    }

    public function storeVendorQuote(Request $request, $id)
    {
        $lead = Lead::findOrFail($id);

        $validated = $request->validate([
            'vendor_name' => 'required|string|max:255',
            'vendor_email' => 'nullable|email|max:255',
            'unit_price' => 'nullable|string|max:100',
            'total_price' => 'required|string|max:100',
            'currency' => 'required|string|max:16',
            'lead_time' => 'nullable|string|max:150',
            'incoterms' => 'nullable|string|max:50',
            'delivery_cost' => 'nullable|string|max:100',
            'payment_terms' => 'nullable|string|max:255',
            'warranty' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:1000',
        ]);

        $validated['lead_id'] = $lead->id;
        $validated['certificate_of_conformity'] = $request->boolean('certificate_of_conformity');

        VendorQuote::create($validated);

        if ($lead->lead_status === Lead::STAGE_RFQ) {
            $lead->update(['lead_status' => Lead::STAGE_QUOTATION_SHARING]);
        }

        return redirect()->back()->with('success', 'Vendor quotation added for comparison!');
    }

    public function selectVendorQuote($leadId, $quoteId)
    {
        $lead = Lead::findOrFail($leadId);
        $quote = VendorQuote::where('lead_id', $lead->id)->findOrFail($quoteId);

        VendorQuote::where('lead_id', $lead->id)->update(['is_selected' => false]);
        $quote->update(['is_selected' => true]);

        $updates = [
            'quoted_amount' => trim($quote->currency . ' ' . $quote->total_price),
        ];
        if (!empty($quote->lead_time)) {
            $updates['lead_time'] = $quote->lead_time;
        }
        if (!empty($quote->payment_terms)) {
            $updates['payment_terms'] = $quote->payment_terms;
        }
        if (in_array($lead->lead_status, [Lead::STAGE_RFQ, Lead::STAGE_QUOTATION_SHARING], true)) {
            $updates['lead_status'] = Lead::STAGE_QUOTATION_APPROVAL;
        }
        $lead->update($updates);

        return redirect()->back()->with('success', "Selected quote from {$quote->vendor_name} and advanced stage to Quotation Approval!");
    }

    public function destroyVendorQuote($leadId, $quoteId)
    {
        $lead = Lead::findOrFail($leadId);
        $quote = VendorQuote::where('lead_id', $lead->id)->findOrFail($quoteId);
        $quote->delete();

        return redirect()->back()->with('success', 'Vendor quotation removed.');
    }

    /**
     * Mark an email as "Not a Business Inquiry", removing it from counts,
     * with an option to blacklist the sender domain.
     */
    public function markNotLead(Request $request, $id)
    {
        $lead = Lead::findOrFail($id);
        $customerEmail = strtolower(trim((string) $lead->customer_email));

        $addedDomainMsg = '';
        if ($request->boolean('exclude_domain') && str_contains($customerEmail, '@')) {
            $domain = substr(strrchr($customerEmail, '@'), 1);
            $domain = ltrim(trim($domain), '@');
            if (str_starts_with($domain, 'www.')) {
                $domain = substr($domain, 4);
            }
            if (!empty($domain) && str_contains($domain, '.')) {
                if (!ExcludedDomain::where('domain', $domain)->exists()) {
                    ExcludedDomain::create([
                        'domain' => $domain,
                        'description' => "Blacklisted via 'Not Relevant' on RFQ #{$lead->id}",
                        'is_active' => true,
                        'created_by' => Auth::id(),
                    ]);
                    $addedDomainMsg = " and domain '{$domain}' was added to Excluded Domains";
                }
            }
        }

        $lead->leadNotes()->delete();
        $lead->vendorQuotes()->delete();
        $lead->delete();

        return redirect()->route('shipment-leads.leads.index')
            ->with('success', "Item #{$id} has been removed from BI Manager{$addedDomainMsg}!");
    }
}
