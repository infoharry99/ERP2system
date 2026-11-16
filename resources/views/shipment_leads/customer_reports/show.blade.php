@extends('shipment_leads.layouts.app')

@section('title', 'Account Details: ' . $customerName . ' - BI Manager')
@section('page_title', 'Buyer & Vendor History')

@section('content')
<!-- Back & Header -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <a href="{{ route('shipment-leads.customer-reports.index') }}" class="text-decoration-none text-muted small fw-semibold d-inline-block mb-1">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Buyer &amp; Vendor Report
        </a>
        <h4 class="fw-bold text-dark mb-0" style="font-size: 1.25rem;">
            <i class="fa-solid fa-user-tie text-primary me-2"></i>{{ $customerName }}
        </h4>
        <div class="text-muted small d-flex flex-wrap gap-3 mt-1">
            <span><i class="fa-regular fa-envelope me-1 text-primary"></i>{{ $email }}</span>
            @if(!empty($companyName))
                <span><i class="fa-regular fa-building me-1 text-primary"></i>{{ $companyName }}</span>
            @endif
            @if(!empty($customerPhone))
                <span><i class="fa-solid fa-phone me-1 text-primary"></i>{{ $customerPhone }}</span>
            @endif
        </div>
    </div>
</div>

<!-- Stage Breakdown Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card card-modern border-0 shadow-sm h-100">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">All Interactions</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $leads->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-modern border-0 shadow-sm h-100">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Active RFQs</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ $rfqLeads->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-modern border-0 shadow-sm h-100">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Quotations &amp; Approvals</div>
                <div class="fs-4 fw-bold text-warning mt-1">{{ $quotationLeads->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-modern border-0 shadow-sm h-100">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">PO / SO &amp; Order Updates</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $finalLeads->count() }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs Card -->
<div class="card card-modern shadow-sm overflow-hidden">
    <div class="card-header bg-white border-bottom px-3 pt-3 pb-0">
        <ul class="nav nav-tabs border-bottom-0" role="tablist">
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'leads' ? 'active fw-bold' : '' }}" href="{{ route('shipment-leads.customer-reports.show', ['email' => $email, 'tab' => 'leads']) }}">
                    All Interactions <span class="badge bg-light text-dark border ms-1">{{ $leads->count() }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'rfq' ? 'active fw-bold' : '' }}" href="{{ route('shipment-leads.customer-reports.show', ['email' => $email, 'tab' => 'rfq']) }}">
                    RFQs <span class="badge bg-light text-primary border ms-1">{{ $rfqLeads->count() }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'quotations' ? 'active fw-bold' : '' }}" href="{{ route('shipment-leads.customer-reports.show', ['email' => $email, 'tab' => 'quotations']) }}">
                    Quotations &amp; Approvals <span class="badge bg-light text-warning border ms-1">{{ $quotationLeads->count() }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'final' ? 'active fw-bold' : '' }}" href="{{ route('shipment-leads.customer-reports.show', ['email' => $email, 'tab' => 'final']) }}">
                    PO / SO &amp; Order Updates <span class="badge bg-light text-success border ms-1">{{ $finalLeads->count() }}</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="card-body p-0">
        @if($activeTab === 'rfq')
            @include('shipment_leads.customer_reports._leads_table', ['tabLeads' => $rfqLeads, 'emptyMessage' => 'No RFQ interactions recorded for this contact.'])
        @elseif($activeTab === 'quotations')
            @include('shipment_leads.customer_reports._leads_table', ['tabLeads' => $quotationLeads, 'emptyMessage' => 'No quotation sharing or approval interactions recorded.'])
        @elseif($activeTab === 'final')
            @include('shipment_leads.customer_reports._leads_table', ['tabLeads' => $finalLeads, 'emptyMessage' => 'No PO/SO confirmations or order updates recorded.'])
        @else
            @include('shipment_leads.customer_reports._leads_table', ['tabLeads' => $leads, 'emptyMessage' => 'No interactions found for this contact.'])
        @endif
    </div>
</div>
@endsection
