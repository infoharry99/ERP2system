@extends('shipment_leads.layouts.app')

@section('title', isset($activeTab) && $activeTab ? $activeTab->name : 'RFQs & Business Interactions')
@section('page_title', isset($activeTab) && $activeTab ? $activeTab->name : 'RFQs & Order Interactions')

@section('content')
@if(isset($activeTab) && $activeTab)
<!-- Subject Line Keyword Filter Card for Active Tab -->
<div class="card border-0 shadow-sm mb-3" style="border-radius: 12px; border-left: 4px solid {{ $activeTab->color }} !important;">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid {{ $activeTab->icon }}" style="color: {{ $activeTab->color }};"></i>
                <span class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $activeTab->name }} — Subject Filter Words &amp; Phrases</span>
                <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">
                    {{ $activeTab->activeKeywords->count() }} active
                </span>
            </div>
            <form method="POST" action="{{ route('shipment-leads.workflow-tabs.rescan', $activeTab->id) }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm" style="border-radius: 8px; font-size: 0.75rem;">
                    <i class="fa-solid fa-arrows-rotate me-1"></i> Re-scan Synced Emails
                </button>
            </form>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            @forelse($activeTab->keywords as $kw)
                <div class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill border {{ $kw->is_active ? 'bg-light text-dark' : 'bg-white text-muted opacity-50' }}" style="font-size: 0.78rem;">
                    <form method="POST" action="{{ route('shipment-leads.workflow-tabs.keywords.toggle', $kw->id) }}" class="m-0 d-inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-link p-0 text-decoration-none {{ $kw->is_active ? 'text-success' : 'text-secondary' }}" title="{{ $kw->is_active ? 'Pause filter' : 'Enable filter' }}" style="font-size: 0.75rem;">
                            <i class="fa-solid {{ $kw->is_active ? 'fa-circle-check' : 'fa-circle-pause' }}"></i>
                        </button>
                    </form>
                    <span class="{{ $kw->is_active ? 'fw-medium' : 'text-decoration-line-through' }}">{{ $kw->keyword }}</span>
                    <form method="POST" action="{{ route('shipment-leads.workflow-tabs.keywords.destroy', $kw->id) }}" class="m-0 d-inline" onsubmit="return confirm('Remove \'{{ addslashes($kw->keyword) }}\' from {{ addslashes($activeTab->name) }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none ms-1" title="Remove" style="font-size: 0.75rem;">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </form>
                </div>
            @empty
                <span class="text-muted small">No subject filter keywords configured for this tab yet. Add one below.</span>
            @endforelse
        </div>

        <form method="POST" action="{{ route('shipment-leads.workflow-tabs.keywords.store', $activeTab->id) }}" class="row g-2 align-items-center mt-1">
            @csrf
            <div class="col-md-5 col-sm-8">
                <input type="text" name="keyword" class="form-control form-control-sm" style="border-radius: 8px; font-size: 0.8125rem;" placeholder="Add word or phrase to filter email subject (e.g. Price Inquiry)..." required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm px-3" style="border-radius: 8px; font-size: 0.8125rem;">
                    <i class="fa-solid fa-plus me-1"></i> Add Word / Phrase
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Filter Card -->
<div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('shipment-leads.leads.index') }}" class="row g-2 align-items-center">
            @if(request()->filled('tab'))
                <input type="hidden" name="tab" value="{{ request('tab') }}">
            @endif
            <div class="col-lg-3 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted" style="border-radius: 8px 0 0 8px;">
                        <i class="fa-solid fa-magnifying-glass" style="font-size: 0.75rem;"></i>
                    </span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" style="border-radius: 0 8px 8px 0; font-size: 0.8125rem;" placeholder="Search contact, company, part #, OEM, PO/SO..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-lg-2 col-md-2">
                <select name="email_account_id" class="form-select form-select-sm" style="border-radius: 8px; font-size: 0.8125rem;">
                    <option value="">All Mailboxes</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ request('email_account_id') == $acc->id ? 'selected' : '' }}>{{ $acc->email }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-2">
                <select name="lead_status" class="form-select form-select-sm" style="border-radius: 8px; font-size: 0.8125rem;">
                    <option value="">All BI Stages</option>
                    @foreach($stages as $key => $meta)
                        <option value="{{ $key }}" {{ request('lead_status') === $key ? 'selected' : '' }}>
                            {{ $meta['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-2">
                <select name="shipment_type" class="form-select form-select-sm" style="border-radius: 8px; font-size: 0.8125rem;">
                    <option value="">All Categories</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" {{ request('shipment_type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-2">
                <select name="reply_status" class="form-select form-select-sm" style="border-radius: 8px; font-size: 0.8125rem;">
                    <option value="">Reply Status</option>
                    <option value="not_replied" {{ request('reply_status') === 'not_replied' ? 'selected' : '' }}>Not Replied</option>
                    <option value="replied" {{ request('reply_status') === 'replied' ? 'selected' : '' }}>Replied</option>
                </select>
            </div>
            <div class="col-lg-1 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm px-2 flex-grow-1" style="border-radius: 8px;" title="Filter">
                    <i class="fa-solid fa-filter me-1" style="font-size: 0.75rem;"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'email_account_id', 'is_read', 'reply_status', 'lead_status', 'shipment_type', 'sort']))
                    <a href="{{ request()->filled('tab') ? route('shipment-leads.leads.index', ['tab' => request('tab')]) : route('shipment-leads.leads.index') }}" class="btn btn-outline-secondary btn-sm px-2" style="border-radius: 8px;" title="Reset Filters">
                        <i class="fa-solid fa-rotate-left" style="font-size: 0.75rem;"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Main Table Card -->
<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center py-2 px-3 border-bottom" style="border-radius: 12px 12px 0 0;">
        <div class="d-flex align-items-center gap-2">
            <h6 class="m-0 fw-bold text-dark" style="font-size: 0.95rem;">
                BI Manager Interactions
            </h6>
            <span class="badge bg-light text-secondary border px-2 py-1" style="font-size: 0.7rem; border-radius: 12px;">
                {{ $leads->total() }} total
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted" style="font-size: 0.75rem;">Sort:</span>
            <div class="btn-group btn-group-sm" role="group">
                <a href="{{ request()->fullUrlWithQuery(['sort' => 'newest']) }}" class="btn btn-sm {{ request('sort', 'newest') === 'newest' ? 'btn-primary' : 'btn-outline-secondary' }}" style="font-size: 0.75rem; padding: 0.2rem 0.6rem;">Newest</a>
                <a href="{{ request()->fullUrlWithQuery(['sort' => 'not_replied']) }}" class="btn btn-sm {{ request('sort') === 'not_replied' ? 'btn-danger' : 'btn-outline-secondary' }}" style="font-size: 0.75rem; padding: 0.2rem 0.6rem;">Unreplied First</a>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table-leads m-0">
                <thead>
                    <tr>
                        <th style="width: 8%;"># / Date</th>
                        <th style="width: 17%;">Buyer / Contact</th>
                        <th style="width: 24%;">Subject &amp; AI Summary</th>
                        <th style="width: 17%;">Part # / OEM / Closing</th>
                        <th style="width: 10%;">Category</th>
                        <th style="width: 13%;">BI Stage &amp; Status</th>
                        <th style="width: 11%; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leads as $lead)
                        @php
                            $initials = '';
                            $nameClean = trim($lead->customer_name ?? '');
                            $nameParts = preg_split('/\s+/', $nameClean);
                            if (!empty($nameParts[0])) $initials .= strtoupper(substr($nameParts[0], 0, 1));
                            if (isset($nameParts[1]) && !empty($nameParts[1])) $initials .= strtoupper(substr($nameParts[1], 0, 1));
                            if (empty($initials)) $initials = strtoupper(substr($lead->customer_email ?? 'BI', 0, 2));
                            $avatarColorIndex = abs(crc32($lead->customer_email ?? $lead->customer_name ?? '')) % 6;
                            $stageMeta = $lead->stage_meta;
                        @endphp
                        <tr class="{{ $lead->reply_status === 'not_replied' ? 'lead-unreplied' : '' }}">
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    @if(!$lead->is_read)
                                        <span class="unread-dot" title="Unread in Mailbox"></span>
                                    @endif
                                    <span class="fw-bold {{ !$lead->is_read ? 'text-primary' : 'text-dark' }}">#{{ $lead->id }}</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.7rem; white-space: nowrap;">
                                    {{ $lead->received_date ? $lead->received_date->format('M d, H:i') : '-' }}
                                </div>
                            </td>

                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-initial avatar-bg-{{ $avatarColorIndex }}" title="{{ $lead->customer_name }}">
                                        {{ $initials }}
                                    </div>
                                    <div class="text-truncate" style="min-width: 0;">
                                        <div class="fw-semibold text-dark text-truncate" title="{{ $lead->customer_name }}">
                                            {{ $lead->customer_name ?: 'Unknown Contact' }}
                                        </div>
                                        @if($lead->company_name)
                                            <div class="text-primary text-truncate fw-medium" style="font-size: 0.68rem;" title="{{ $lead->company_name }}">
                                                {{ $lead->company_name }}
                                            </div>
                                        @endif
                                        <div class="text-muted text-truncate" style="font-size: 0.68rem;" title="{{ $lead->customer_email }}">
                                            {{ $lead->customer_email }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div class="text-truncate">
                                    <a href="{{ route('shipment-leads.leads.show', $lead->id) }}" class="text-decoration-none {{ !$lead->is_read ? 'fw-bold text-dark' : 'fw-semibold text-secondary' }} text-truncate d-block" title="{{ $lead->email_subject }}">
                                        {{ $lead->email_subject ?: 'No Subject' }}
                                    </a>
                                    @if($lead->ai_summary)
                                        <span class="text-secondary text-truncate d-block" style="font-size: 0.7rem;" title="{{ $lead->ai_summary }}">
                                            <i class="fa-solid fa-wand-magic-sparkles text-primary me-1" style="font-size: 0.65rem;"></i>{{ $lead->ai_summary }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td>
                                <div class="d-flex flex-column gap-0.5" style="font-size: 0.72rem;">
                                    @if($lead->manufacturer)
                                        <span class="text-dark fw-semibold text-truncate" title="{{ $lead->manufacturer }}">
                                            <i class="fa-solid fa-industry text-muted me-1" style="font-size: 0.65rem;"></i>{{ $lead->manufacturer }}
                                        </span>
                                    @endif
                                    @if($lead->part_number)
                                        <span class="text-muted text-truncate" title="{{ $lead->part_number }}">
                                            <i class="fa-solid fa-barcode text-muted me-1" style="font-size: 0.65rem;"></i>{{ $lead->part_number }}
                                        </span>
                                    @endif
                                    <div class="d-flex flex-wrap gap-1 mt-0.5">
                                        @if($lead->line_items_count > 0)
                                            <span class="badge bg-light text-dark border" style="font-size: 0.65rem;">{{ $lead->line_items_count }} item(s)</span>
                                        @endif
                                        @if($lead->closing_date)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.65rem;">Due: {{ $lead->closing_date }}</span>
                                        @endif
                                        @if(($lead->vendor_quotes_count ?? 0) > 0)
                                            <span class="badge bg-info-subtle text-info-emphasis border" style="font-size: 0.65rem;">{{ $lead->vendor_quotes_count }} quote(s)</span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="pill-status pill-type">{{ $lead->category_label }}</span>
                            </td>

                            <td>
                                <div class="d-flex flex-column gap-1 align-items-start">
                                    <span class="pill-status" style="background-color: {{ $stageMeta['bg'] }}; color: {{ $stageMeta['color'] }}; border: 1px solid {{ $stageMeta['border'] }};">
                                        <i class="fa-solid {{ $stageMeta['icon'] }} me-1" style="font-size: 0.6rem;"></i>{{ $stageMeta['short'] }}
                                    </span>

                                    @if($lead->reply_status === 'replied')
                                        <span class="pill-status pill-replied">
                                            <i class="fa-solid fa-circle-check me-1" style="font-size: 0.55rem;"></i>Replied
                                        </span>
                                    @else
                                        <span class="pill-status pill-not-replied">
                                            <i class="fa-solid fa-circle-exclamation me-1" style="font-size: 0.55rem;"></i>Not Replied
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('shipment-leads.leads.show', $lead->id) }}" class="btn-action-open" title="Open Details & Compare Quotes">
                                        <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.65rem;"></i> Open
                                    </a>
                                    <button type="button" class="btn-action-not-lead" onclick="openNotLeadModal({{ $lead->id }}, '{{ addslashes($lead->customer_name ?? 'Unknown') }}', '{{ addslashes($lead->customer_email) }}')" title="Remove Non-Business Email">
                                        <i class="fa-solid fa-ban" style="font-size: 0.65rem;"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-inbox fa-3x mb-2 text-secondary d-block" style="opacity: 0.5;"></i>
                                <span class="fw-semibold">No RFQs or order interactions found matching current filters.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center border-top" style="border-radius: 0 0 12px 12px;">
        <div class="text-muted" style="font-size: 0.75rem;">
            Showing <strong>{{ $leads->firstItem() ?? 0 }}</strong> to <strong>{{ $leads->lastItem() ?? 0 }}</strong> of <strong>{{ $leads->total() }}</strong> records
        </div>
        <div>
            {{ $leads->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

<!-- Modal: Mark as Not Relevant -->
<div class="modal fade" id="notLeadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; border: 1px solid #e2e8f0;">
            <form id="notLeadForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-header py-3 bg-light" style="border-radius: 12px 12px 0 0;">
                    <h6 class="modal-title fw-bold text-dark">
                        <i class="fa-solid fa-ban text-danger me-2"></i>Remove Non-Business Email
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <p class="small text-dark mb-2">Are you sure you want to remove this email from BI Manager?</p>
                    <div class="p-2 mb-3 rounded-2 bg-light border small text-muted">
                        <div><strong>Contact:</strong> <span id="notLeadCustomer" class="text-dark fw-semibold"></span></div>
                        <div><strong>Email:</strong> <span id="notLeadEmail" class="text-primary"></span></div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="exclude_domain" id="notLeadExcludeDomain" value="1">
                        <label class="form-check-label small text-dark" for="notLeadExcludeDomain">
                            Also blacklist domain <code id="notLeadDomainName" class="fw-bold text-danger"></code> in <strong>Excluded Domains</strong>.
                        </label>
                    </div>
                </div>
                <div class="modal-footer py-2 bg-light" style="border-radius: 0 0 12px 12px;">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm fw-semibold">
                        <i class="fa-solid fa-ban me-1"></i> Confirm Removal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openNotLeadModal(leadId, customerName, customerEmail) {
    const form = document.getElementById('notLeadForm');
    form.action = `{{ url('/bi-manager/leads') }}/${leadId}/mark-not-lead`;
    document.getElementById('notLeadCustomer').textContent = customerName;
    document.getElementById('notLeadEmail').textContent = customerEmail;

    let domain = '';
    if (customerEmail && customerEmail.includes('@')) {
        domain = customerEmail.split('@')[1].trim();
    }
    document.getElementById('notLeadDomainName').textContent = domain ? '@' + domain : '';
    document.getElementById('notLeadExcludeDomain').checked = false;

    const modal = new bootstrap.Modal(document.getElementById('notLeadModal'));
    modal.show();
}
</script>
@endsection
