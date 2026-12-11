<?php

namespace App\Http\Controllers\ShipmentLead;

use App\Http\Controllers\Controller;
use App\Models\ShipmentLead\EmailAccount;
use App\Models\ShipmentLead\Lead;
use App\Models\ShipmentLead\VendorQuote;
use App\Models\ShipmentLead\WorkflowTab;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $startOfWeek = Carbon::now()->startOfWeek();

        $totalLeads = Lead::count();
        $newToday = Lead::whereDate('received_date', $today)->count();
        $thisWeek = Lead::where('received_date', '>=', $startOfWeek)->count();
        $notRepliedCount = Lead::where('reply_status', 'not_replied')->count();
        $repliedCount = Lead::where('reply_status', 'replied')->count();

        // 5 BI Manager Workflow Stages
        $rfqCount = Lead::where('lead_status', Lead::STAGE_RFQ)->count();
        $quotationSharingCount = Lead::where('lead_status', Lead::STAGE_QUOTATION_SHARING)->count();
        $quotationApprovalCount = Lead::where('lead_status', Lead::STAGE_QUOTATION_APPROVAL)->count();
        $orderConfirmationCount = Lead::where('lead_status', Lead::STAGE_ORDER_CONFIRMATION)->count();
        $orderUpdatesCount = Lead::where('lead_status', Lead::STAGE_ORDER_UPDATES)->count();
        $vendorQuotesCount = VendorQuote::count();
        $workflowTabs = WorkflowTab::getTabsWithCounts();

        $unrepliedLeads = Lead::where('reply_status', 'not_replied')
            ->with(['account', 'assignedUser'])
            ->orderBy('received_date', 'asc')
            ->take(8)
            ->get();

        $recentLeads = Lead::with(['account', 'assignedUser'])
            ->latest('received_date')
            ->take(8)
            ->get();

        $dates = [];
        $leadsByDayCounts = [];
        $repliedByDayCounts = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dates[] = $date->format('M d');
            $leadsByDayCounts[] = Lead::whereDate('received_date', $date)->count();
            $repliedByDayCounts[] = Lead::whereDate('received_date', $date)
                ->where('reply_status', 'replied')
                ->count();
        }

        $mailboxData = [];
        $accounts = EmailAccount::withCount('leads')->get();
        foreach ($accounts as $acc) {
            $mailboxData[$acc->email] = $acc->leads_count;
        }

        $categoryCounts = [];
        foreach (Lead::CATEGORIES as $key => $label) {
            $categoryCounts[$label] = Lead::where('shipment_type', $key)->count();
        }

        $lastSyncTime = EmailAccount::max('last_sync_at');

        return view('shipment_leads.dashboard', compact(
            'totalLeads',
            'newToday',
            'thisWeek',
            'notRepliedCount',
            'repliedCount',
            'rfqCount',
            'quotationSharingCount',
            'quotationApprovalCount',
            'orderConfirmationCount',
            'orderUpdatesCount',
            'vendorQuotesCount',
            'workflowTabs',
            'unrepliedLeads',
            'recentLeads',
            'dates',
            'leadsByDayCounts',
            'repliedByDayCounts',
            'mailboxData',
            'categoryCounts',
            'lastSyncTime'
        ));
    }
}
