@extends('shipment_leads.layouts.app')

@section('title', 'Buyer & Vendor Reports - BI Manager')
@section('page_title', 'Buyer & Vendor Interaction Report')

@section('content')
<!-- Header & Breadcrumb -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-0" style="font-size: 1.25rem;">
            <i class="fa-solid fa-address-book text-primary me-2"></i>Buyer &amp; Vendor Interaction Report
        </h4>
        <p class="text-muted small mb-0">
            Account-wise aggregation across RFQs, Quotation Sharing, Approvals, PO/SO Confirmations, and Order Updates.
        </p>
    </div>
    <div>
        <a href="{{ route('shipment-leads.leads.index') }}" class="btn btn-outline-secondary btn-sm px-3" style="border-radius: 8px;">
            <i class="fa-solid fa-list me-1"></i> All Interactions
        </a>
    </div>
</div>

<!-- Summary KPI Strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-modern h-100 border-0 shadow-sm">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Unique Accounts</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($totalUniqueCustomers) }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">{{ number_format($totalLeads) }} total interactions</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-modern h-100 border-0 shadow-sm">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">RFQs</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($totalRfqs) }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">Requests for quotation</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-modern h-100 border-0 shadow-sm">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Quotation Sharing</div>
                <div class="fs-4 fw-bold text-warning mt-1">{{ number_format($totalQuotations) }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">Offers shared</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-modern h-100 border-0 shadow-sm">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Approvals</div>
                <div class="fs-4 fw-bold text-info mt-1">{{ number_format($totalApprovals) }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">Accepted quotes</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-modern h-100 border-0 shadow-sm">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">PO / SO Confirmed</div>
                <div class="fs-4 fw-bold mt-1" style="color: #6d28d9;">{{ number_format($totalConfirmations) }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">Final orders</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card card-modern h-100 border-0 shadow-sm">
            <div class="card-body py-3 px-3">
                <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Order Updates</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ number_format($totalUpdates) }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">{{ number_format($totalReplied) }} replied threads</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Search Bar -->
<div class="card card-modern p-3 mb-4 shadow-sm">
    <form action="{{ route('shipment-leads.customer-reports.index') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-lg-5 col-md-6">
            <label class="form-label small fw-bold text-muted mb-1" style="font-size: 0.75rem;">Search Contact / Company / Email</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Name, email, or company..." value="{{ request('search') }}">
            </div>
        </div>

        <div class="col-lg-3 col-md-3">
            <label class="form-label small fw-bold text-muted mb-1" style="font-size: 0.75rem;">Filter By Stage / Activity</label>
            <select name="filter" class="form-select form-select-sm">
                <option value="">All Accounts</option>
                <option value="has_quotations" {{ request('filter') === 'has_quotations' ? 'selected' : '' }}>Has Quotation Sharing</option>
                <option value="has_approvals" {{ request('filter') === 'has_approvals' ? 'selected' : '' }}>Has Quotation Approval</option>
                <option value="has_final" {{ request('filter') === 'has_final' ? 'selected' : '' }}>Has PO / SO Confirmation</option>
                <option value="has_updates" {{ request('filter') === 'has_updates' ? 'selected' : '' }}>Has Order Updates</option>
                <option value="has_replied" {{ request('filter') === 'has_replied' ? 'selected' : '' }}>Has Replied Threads</option>
                <option value="unreplied_only" {{ request('filter') === 'unreplied_only' ? 'selected' : '' }}>Pending Reply Only</option>
            </select>
        </div>

        <div class="col-lg-2 col-md-3">
            <label class="form-label small fw-bold text-muted mb-1" style="font-size: 0.75rem;">Sort By</label>
            <select name="sort" class="form-select form-select-sm">
                <option value="last_inquiry_desc" {{ request('sort', 'last_inquiry_desc') === 'last_inquiry_desc' ? 'selected' : '' }}>Latest Activity</option>
                <option value="total_leads_desc" {{ request('sort') === 'total_leads_desc' ? 'selected' : '' }}>Most Interactions</option>
                <option value="rfq_leads_desc" {{ request('sort') === 'rfq_leads_desc' ? 'selected' : '' }}>Most RFQs</option>
                <option value="quotation_leads_desc" {{ request('sort') === 'quotation_leads_desc' ? 'selected' : '' }}>Most Quotations</option>
                <option value="final_leads_desc" {{ request('sort') === 'final_leads_desc' ? 'selected' : '' }}>Most Confirmations</option>
                <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Name (A - Z)</option>
            </select>
        </div>

        <div class="col-lg-2 col-md-12 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm px-3 flex-grow-1" style="border-radius: 8px;">
                <i class="fa-solid fa-filter me-1"></i> Filter
            </button>
            @if(request()->hasAny(['search', 'filter', 'sort']))
                <a href="{{ route('shipment-leads.customer-reports.index') }}" class="btn btn-outline-secondary btn-sm px-2" style="border-radius: 8px;" title="Reset Filters">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            @endif
        </div>
    </form>
</div>

<!-- Accounts Listing Table -->
<div class="card card-modern shadow-sm overflow-hidden mb-4">
    <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark" style="font-size: 0.85rem;">
            <i class="fa-solid fa-table-list text-primary me-1.5"></i>
            Buyers &amp; Vendors
            <span class="badge bg-light text-primary border ms-1" style="font-size: 0.75rem;">{{ number_format($customers->total()) }} total</span>
        </span>
        <span class="text-muted small" style="font-size: 0.78rem;">
            Showing {{ $customers->firstItem() ?? 0 }} - {{ $customers->lastItem() ?? 0 }} of {{ $customers->total() }}
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
            <thead class="table-light">
                <tr>
                    <th style="width: 45px;" class="text-center">#</th>
                    <th>Contact / Company</th>
                    <th>Email</th>
                    <th class="text-center">Total</th>
                    <th class="text-center">RFQ</th>
                    <th class="text-center">Quotations</th>
                    <th class="text-center">Approvals</th>
                    <th class="text-center">PO / SO</th>
                    <th class="text-center">Updates</th>
                    <th style="width: 140px;">Last Activity</th>
                    <th class="text-center" style="width: 110px;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $index => $customer)
                    <tr>
                        <td class="text-center text-muted fw-semibold">{{ $customers->firstItem() + $index }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="width: 32px; height: 32px; min-width: 32px; background: linear-gradient(135deg, #0284c7, #38bdf8); font-size: 0.78rem;">
                                    {{ strtoupper(substr($customer->customer_name ?: ($customer->email ?: 'U'), 0, 1)) }}
                                </div>
                                <div class="text-truncate" style="max-width: 210px;">
                                    <div class="fw-bold text-dark text-truncate" title="{{ $customer->customer_name }}">
                                        {{ $customer->customer_name }}
                                    </div>
                                    @if(!empty($customer->company_name))
                                        <div class="text-muted text-truncate" style="font-size: 0.72rem;" title="{{ $customer->company_name }}">
                                            <i class="fa-regular fa-building me-1"></i>{{ $customer->company_name }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('shipment-leads.customer-reports.show', ['email' => $customer->email]) }}" class="text-decoration-none fw-semibold text-primary">
                                {{ $customer->email }}
                            </a>
                        </td>
                        <td class="text-center">
                            <a href="{{ route('shipment-leads.customer-reports.show', ['email' => $customer->email, 'tab' => 'leads']) }}" class="badge rounded-pill text-decoration-none px-2.5 py-1" style="background-color: #f0f9ff; color: #0284c7; border: 1px solid #bae6fd;">
                                {{ number_format($customer->total_leads) }}
                            </a>
                        </td>
                        <td class="text-center">
                            @if($customer->rfq_leads > 0)
                                <a href="{{ route('shipment-leads.customer-reports.show', ['email' => $customer->email, 'tab' => 'rfq']) }}" class="badge rounded-pill text-decoration-none px-2.5 py-1" style="background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">
                                    {{ number_format($customer->rfq_leads) }}
                                </a>
                            @else
                                <span class="badge rounded-pill bg-light text-muted border px-2 py-1">0</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($customer->quotation_leads > 0)
                                <a href="{{ route('shipment-leads.customer-reports.show', ['email' => $customer->email, 'tab' => 'quotations']) }}" class="badge rounded-pill text-decoration-none px-2.5 py-1" style="background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                                    {{ number_format($customer->quotation_leads) }}
                                </a>
                            @else
                                <span class="badge rounded-pill bg-light text-muted border px-2 py-1">0</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($customer->approval_leads > 0)
                                <span class="badge rounded-pill px-2.5 py-1" style="background-color: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc;">
                                    {{ number_format($customer->approval_leads) }}
                                </span>
                            @else
                                <span class="badge rounded-pill bg-light text-muted border px-2 py-1">0</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($customer->final_leads > 0)
                                <a href="{{ route('shipment-leads.customer-reports.show', ['email' => $customer->email, 'tab' => 'final']) }}" class="badge rounded-pill text-decoration-none px-2.5 py-1" style="background-color: #ede9fe; color: #6d28d9; border: 1px solid #c4b5fd;">
                                    {{ number_format($customer->final_leads) }}
                                </a>
                            @else
                                <span class="badge rounded-pill bg-light text-muted border px-2 py-1">0</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($customer->update_leads > 0)
                                <a href="{{ route('shipment-leads.customer-reports.show', ['email' => $customer->email, 'tab' => 'final']) }}" class="badge rounded-pill text-decoration-none px-2.5 py-1" style="background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
                                    {{ number_format($customer->update_leads) }}
                                </a>
                            @else
                                <span class="badge rounded-pill bg-light text-muted border px-2 py-1">0</span>
                            @endif
                        </td>
                        <td class="text-muted" style="font-size: 0.75rem;">
                            @if($customer->last_inquiry_date)
                                <div><i class="fa-regular fa-clock me-1 text-primary"></i>{{ \Carbon\Carbon::parse($customer->last_inquiry_date)->timezone('Europe/London')->format('M d, Y H:i') }}</div>
                                <div class="text-secondary" style="font-size: 0.7rem;">{{ \Carbon\Carbon::parse($customer->last_inquiry_date)->diffForHumans() }}</div>
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('shipment-leads.customer-reports.show', ['email' => $customer->email]) }}" class="btn btn-outline-primary btn-sm px-2.5 py-1" style="border-radius: 6px; font-size: 0.75rem; font-weight: 600;">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-users-slash fa-3x mb-2 text-secondary d-block" style="opacity: 0.4;"></i>
                            <span class="fw-semibold">No buyer or vendor accounts found matching your filters.</span>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
        <div class="card-footer bg-white py-2 px-3 border-top d-flex justify-content-between align-items-center">
            <span class="text-muted small">Showing page {{ $customers->currentPage() }} of {{ $customers->lastPage() }}</span>
            <div>{{ $customers->links() }}</div>
        </div>
    @endif
</div>
@endsection
