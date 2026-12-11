<?php

namespace App\Http\Controllers;

use App\Models\ShipmentLead\EmailAccount;
use App\Models\ShipmentLead\Lead;
use App\Models\ShipmentLead\VendorQuote;
use App\Models\ShipmentLead\WorkflowTab;
use Carbon\Carbon;

class HomeController extends Controller
{
    /**
     * Display public BI Manager RFQ & Order Interaction overview without requiring login.
     * Confidential email bodies and contact details remain protected behind authentication.
     */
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

        // 14-day intake and reply trend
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

        // Category breakdown counts
        $categoryCounts = [];
        foreach (Lead::CATEGORIES as $key => $label) {
            $categoryCounts[$label] = Lead::where('shipment_type', $key)->count();
        }

        $lastSyncTime = EmailAccount::max('last_sync_at');

        return view('home', compact(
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
            'dates',
            'leadsByDayCounts',
            'repliedByDayCounts',
            'categoryCounts',
            'lastSyncTime'
        ));
    }
}
