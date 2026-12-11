@extends('shipment_leads.layouts.app')

@section('title', 'RFQ / Interaction #' . $lead->id)
@section('page_title', 'BI Interaction #' . $lead->id)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <a href="{{ route('shipment-leads.leads.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Interactions
    </a>

    <div class="d-flex flex-wrap align-items-center gap-2">
        @if($lead->closing_date)
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-2">
                <i class="fa-regular fa-calendar-xmark me-1"></i> Closing Date: {{ $lead->closing_date }}
            </span>
        @endif

        @if($lead->reply_status === 'replied')
            <span class="badge badge-replied px-3 py-2"><i class="fa-solid fa-circle-check me-1"></i> Replied</span>
        @else
            <span class="badge badge-not-replied px-3 py-2"><i class="fa-solid fa-circle-exclamation me-1"></i> Not Replied</span>
        @endif

        <button type="button" class="btn btn-outline-danger btn-sm px-3" data-bs-toggle="modal" data-bs-target="#notLeadShowModal" style="border-radius: 8px;">
            <i class="fa-solid fa-ban me-1"></i> Not Relevant
        </button>
    </div>
</div>

<!-- 11-Tab Interactive BI Manager Workflow Stage -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold text-dark small text-uppercase"><i class="fa-solid fa-diagram-project text-primary me-1"></i> BI Manager Workflow Stage</span>
            <span class="badge" style="background-color: {{ $lead->stage_meta['bg'] }}; color: {{ $lead->stage_meta['color'] }}; border: 1px solid {{ $lead->stage_meta['border'] }};">
                {{ $lead->stage_label }}
            </span>
        </div>
        <div class="row g-2">
            @foreach($workflowTabs as $wfTab)
                @php
                    $matchesSubject = false;
                    foreach ($wfTab->activeKeywords as $kw) {
                        if (\App\Models\ShipmentLead\WorkflowTab::subjectMatchesKeyword((string) $lead->email_subject, $kw->keyword)) {
                            $matchesSubject = true;
                            break;
                        }
                    }
                    $isCurrent = $lead->lead_status === $wfTab->slug || $matchesSubject;
                @endphp
                <div class="col-xl-3 col-lg-4 col-md-4 col-6">
                    <form action="{{ route('shipment-leads.leads.update-status', $lead->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="lead_status" value="{{ $wfTab->slug }}">
                        <button type="submit" class="btn w-100 text-start p-2 rounded-3 border" style="background-color: {{ $isCurrent ? '#f0f9ff' : '#f8fafc' }}; border-color: {{ $isCurrent ? $wfTab->color : '#e2e8f0' }} !important;">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="fw-bold text-truncate" style="font-size: 0.72rem; color: {{ $isCurrent ? $wfTab->color : '#475569' }};">
                                    <i class="fa-solid {{ $wfTab->icon }} me-1"></i>{{ $wfTab->name }}
                                </span>
                                @if($isCurrent)
                                    <i class="fa-solid fa-circle-check" style="color: {{ $wfTab->color }}; font-size: 0.75rem;"></i>
                                @endif
                            </div>
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>

@if($lead->ai_summary)
<div class="card border-0 shadow-sm mb-3 bg-white border-start border-4 border-primary">
    <div class="card-body p-3">
        <div class="d-flex align-items-center mb-1">
            <span class="badge bg-primary me-2"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> AI Summary</span>
            <small class="text-muted">Extracted RFQ / Order Overview</small>
        </div>
        <div class="m-0 text-dark fw-semibold" style="font-size: 0.9rem; line-height: 1.7;">{!! nl2br(e(html_entity_decode(strip_tags($lead->ai_summary), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) !!}</div>
    </div>
</div>
@endif

<div class="row g-4">
    <!-- Left Column: Buyer/Vendor Info, Specs & Notes -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold py-2.5">
                <i class="fa-solid fa-building text-primary me-2"></i> Buyer / Vendor Contact
            </div>
            <div class="card-body small">
                <p class="mb-1"><strong>Contact:</strong> {{ $lead->customer_name }}</p>
                <p class="mb-1"><strong>Company:</strong> {{ $lead->company_name ?: 'Not detected' }}</p>
                <p class="mb-1"><strong>Email:</strong> <a href="mailto:{{ $lead->customer_email }}">{{ $lead->customer_email }}</a></p>
                <p class="mb-1"><strong>Phone:</strong> {{ $lead->customer_phone ?: 'Not provided' }}</p>
                @if($lead->project_name)
                    <p class="mb-0"><strong>Project:</strong> {{ $lead->project_name }}</p>
                @endif
            </div>
        </div>

        <!-- Stage & Owner Assignment -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold py-2.5">
                <i class="fa-solid fa-sliders text-warning me-2"></i> Stage &amp; Assignment
            </div>
            <div class="card-body">
                <form action="{{ route('shipment-leads.leads.update-status', $lead->id) }}" method="POST" class="mb-3">
                    @csrf
                    @method('PATCH')
                    <label class="form-label small fw-bold">BI Manager Stage:</label>
                    <div class="input-group input-group-sm">
                        <select name="lead_status" class="form-select">
                            @foreach($workflowTabs as $wfTab)
                                <option value="{{ $wfTab->slug }}" {{ $lead->lead_status === $wfTab->slug ? 'selected' : '' }}>
                                    {{ $wfTab->name }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-dark">Update</button>
                    </div>
                </form>

                <form action="{{ route('shipment-leads.leads.assign', $lead->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <label class="form-label small fw-bold">Assigned Procurement Rep:</label>
                    <div class="input-group input-group-sm">
                        <select name="assigned_to" class="form-select">
                            <option value="">-- Unassigned --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ $lead->assigned_to == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-primary">Assign</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Extracted RFQ & Order Details -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold py-2.5 d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-clipboard-list text-success me-2"></i> RFQ &amp; Order Specifications</span>
                <span class="badge bg-light text-dark border">{{ $lead->category_label }}</span>
            </div>
            <div class="card-body">
                <form action="{{ route('shipment-leads.leads.update-extracted', $lead->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">RFQ Reference</label>
                            <input type="text" name="rfq_reference" class="form-control form-control-sm" value="{{ $lead->rfq_reference }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Closing Date / Deadline</label>
                            <input type="text" name="closing_date" class="form-control form-control-sm" value="{{ $lead->closing_date }}">
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">PO Number (Supplier)</label>
                            <input type="text" name="po_number" class="form-control form-control-sm" value="{{ $lead->po_number }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">SO Number (Customer)</label>
                            <input type="text" name="so_number" class="form-control form-control-sm" value="{{ $lead->so_number }}">
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Manufacturer / OEM</label>
                            <input type="text" name="manufacturer" class="form-control form-control-sm" value="{{ $lead->manufacturer }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Part Number(s)</label>
                            <input type="text" name="part_number" class="form-control form-control-sm" value="{{ $lead->part_number }}">
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Category</label>
                            <select name="shipment_type" class="form-select form-select-sm">
                                @foreach($categories as $key => $label)
                                    <option value="{{ $key }}" {{ $lead->shipment_type === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Delivery Location</label>
                            <input type="text" name="delivery_location" class="form-control form-control-sm" value="{{ $lead->delivery_location }}">
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Incoterms</label>
                            <input type="text" name="incoterms" class="form-control form-control-sm" value="{{ $lead->incoterms }}" placeholder="DDP, EXW, CIF">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Lead Time</label>
                            <input type="text" name="lead_time" class="form-control form-control-sm" value="{{ $lead->lead_time }}">
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Quoted Amount</label>
                            <input type="text" name="quoted_amount" class="form-control form-control-sm" value="{{ $lead->quoted_amount }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Order Update Status</label>
                            <input type="text" name="order_update_status" class="form-control form-control-sm" value="{{ $lead->order_update_status }}" placeholder="processing / dispatched / paid">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small">Payment Terms</label>
                        <input type="text" name="payment_terms" class="form-control form-control-sm" value="{{ $lead->payment_terms }}">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small">Mandatory Requirements (CoC, Datasheets, Origin, Warranty)</label>
                        <textarea name="mandatory_requirements" class="form-control form-control-sm" rows="2">{{ $lead->mandatory_requirements }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-sm btn-success w-100 mt-1">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Specifications
                    </button>
                </form>
            </div>
        </div>

        <!-- Internal Notes -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-2.5">
                <i class="fa-solid fa-note-sticky text-info me-2"></i> Internal Team Notes
            </div>
            <div class="card-body">
                <form action="{{ route('shipment-leads.leads.add-note', $lead->id) }}" method="POST" class="mb-3">
                    @csrf
                    <textarea name="note" class="form-control form-control-sm mb-2" rows="2" placeholder="Write internal note..." required></textarea>
                    <button type="submit" class="btn btn-sm btn-info text-white">Add Note</button>
                </form>

                <div style="max-height: 220px; overflow-y: auto;">
                    @forelse($lead->leadNotes as $note)
                        <div class="p-2 mb-2 bg-light rounded border">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="fw-bold">{{ $note->user->name ?? 'Team Member' }}</small>
                                <small class="text-muted">{{ $note->created_at->diffForHumans() }}</small>
                            </div>
                            <small class="text-dark d-block">{{ $note->note }}</small>
                        </div>
                    @empty
                        <small class="text-muted">No internal notes added yet.</small>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Line Items, Vendor Quote Comparison & Email Thread -->
    <div class="col-lg-7">
        <!-- Extracted Line Items Table -->
        @if(!empty($lead->line_items))
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-2.5 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="fa-solid fa-list-ol text-primary me-2"></i>Extracted RFQ Line Items ({{ count($lead->line_items) }})</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle m-0" style="font-size: 0.8rem;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 45px;">#</th>
                                <th>Description</th>
                                <th>Part Number</th>
                                <th>Manufacturer / OEM</th>
                                <th style="width: 90px;">Qty / UOM</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lead->line_items as $item)
                                <tr>
                                    <td class="fw-bold">{{ $item['item_no'] ?? $loop->iteration }}</td>
                                    <td>{{ $item['description'] ?? '-' }}</td>
                                    <td><code>{{ $item['part_number'] ?? '-' }}</code></td>
                                    <td>{{ $item['manufacturer'] ?? '-' }}</td>
                                    <td class="fw-semibold">{{ trim(($item['quantity'] ?? '-') . ' ' . ($item['uom'] ?? '')) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        <!-- Vendor Quotation Comparison -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-2.5 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="fa-solid fa-scale-balanced text-warning me-2"></i>Vendor Quotation Comparison ({{ $lead->vendorQuotes->count() }})</span>
                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#addVendorQuoteForm">
                    <i class="fa-solid fa-plus me-1"></i> Add Vendor Quote
                </button>
            </div>
            <div class="card-body p-3">
                <div class="collapse {{ $lead->vendorQuotes->isEmpty() ? '' : '' }} mb-3" id="addVendorQuoteForm">
                    <form action="{{ route('shipment-leads.leads.vendor-quotes.store', $lead->id) }}" method="POST" class="p-3 rounded bg-light border">
                        @csrf
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Vendor / Supplier Name *</label>
                                <input type="text" name="vendor_name" class="form-control form-control-sm" required placeholder="e.g. Phoenix Contact UK">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Vendor Email</label>
                                <input type="email" name="vendor_email" class="form-control form-control-sm" placeholder="sales@vendor.com">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Currency *</label>
                                <select name="currency" class="form-select form-select-sm">
                                    <option value="GBP">GBP (£)</option>
                                    <option value="USD">USD ($)</option>
                                    <option value="EUR">EUR (€)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Unit Price</label>
                                <input type="text" name="unit_price" class="form-control form-control-sm" placeholder="125.00">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Total Price *</label>
                                <input type="text" name="total_price" class="form-control form-control-sm" required placeholder="1,250.00">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Lead Time</label>
                                <input type="text" name="lead_time" class="form-control form-control-sm" placeholder="2-3 weeks">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Incoterms</label>
                                <input type="text" name="incoterms" class="form-control form-control-sm" placeholder="DDP UK">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Delivery Cost</label>
                                <input type="text" name="delivery_cost" class="form-control form-control-sm" placeholder="£45.00">
                            </div>
                        </div>
                        <div class="row g-2 mb-2 align-items-center">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Payment Terms</label>
                                <input type="text" name="payment_terms" class="form-control form-control-sm" placeholder="Net 30 days">
                            </div>
                            <div class="col-md-6 pt-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="certificate_of_conformity" value="1" id="cocCheck">
                                    <label class="form-check-label small" for="cocCheck">Certificate of Conformity Included</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Save Vendor Quote</button>
                    </form>
                </div>

                @if($lead->vendorQuotes->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle m-0" style="font-size: 0.8rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Vendor</th>
                                    <th>Total Price</th>
                                    <th>Lead Time</th>
                                    <th>Terms / CoC</th>
                                    <th class="text-center">Decision</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lead->vendorQuotes as $vq)
                                    <tr class="{{ $vq->is_selected ? 'table-success' : '' }}">
                                        <td>
                                            <div class="fw-bold">{{ $vq->vendor_name }}</div>
                                            @if($vq->vendor_email)
                                                <small class="text-muted">{{ $vq->vendor_email }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark">{{ $vq->currency }} {{ $vq->total_price }}</span>
                                            @if($vq->delivery_cost)
                                                <div class="text-muted" style="font-size: 0.7rem;">Delivery: {{ $vq->delivery_cost }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $vq->lead_time ?: '-' }}</td>
                                        <td>
                                            <div>{{ $vq->incoterms ?: '-' }} {{ $vq->payment_terms ? '· ' . $vq->payment_terms : '' }}</div>
                                            @if($vq->certificate_of_conformity)
                                                <span class="badge bg-success-subtle text-success border" style="font-size: 0.65rem;">CoC Ready</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                @if($vq->is_selected)
                                                    <span class="badge bg-success px-2 py-1"><i class="fa-solid fa-check me-1"></i>Approved</span>
                                                @else
                                                    <form action="{{ route('shipment-leads.leads.vendor-quotes.select', [$lead->id, $vq->id]) }}" method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size: 0.72rem;">Select</button>
                                                    </form>
                                                @endif
                                                <form action="{{ route('shipment-leads.leads.vendor-quotes.destroy', [$lead->id, $vq->id]) }}" method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-outline-danger py-0 px-1.5" style="font-size: 0.72rem;"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-muted small text-center py-2">
                        No vendor quotations logged yet. Click <strong>Add Vendor Quote</strong> to compare pricing, lead time, and terms.
                    </div>
                @endif
            </div>
        </div>

        <!-- Original Email, Thread & Attachments -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-2">
                <ul class="nav nav-tabs card-header-tabs" id="leadTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" id="email-tab" data-bs-toggle="tab" data-bs-target="#emailTabContent" type="button">
                            <i class="fa-solid fa-envelope me-1"></i> Original Email
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="thread-tab" data-bs-toggle="tab" data-bs-target="#threadTabContent" type="button">
                            <i class="fa-solid fa-comments me-1"></i> Thread ({{ $conversation->count() }})
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="attachments-tab" data-bs-toggle="tab" data-bs-target="#attachmentsTabContent" type="button">
                            <i class="fa-solid fa-paperclip me-1"></i> Attachments ({{ $lead->email->attachments->count() ?? 0 }})
                        </button>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="emailTabContent" role="tabpanel">
                        <div class="mb-3 p-3 bg-light rounded border">
                            <h5 class="m-0 fw-bold text-dark">{{ $lead->email_subject }}</h5>
                            <hr class="my-2">
                            <div class="row text-muted small">
                                <div class="col-md-6"><strong>From:</strong> {{ $lead->customer_name }} &lt;{{ $lead->customer_email }}&gt;</div>
                                <div class="col-md-6"><strong>Date:</strong> {{ $lead->received_date ? $lead->received_date->format('Y-m-d H:i:s') : 'N/A' }}</div>
                                <div class="col-md-6"><strong>Mailbox:</strong> {{ $lead->account->email ?? 'N/A' }}</div>
                                <div class="col-md-6"><strong>Message ID:</strong> {{ $lead->email->message_id ?? 'N/A' }}</div>
                            </div>
                        </div>

                        <div class="email-body-container p-3 border rounded bg-white" style="min-height: 320px; max-height: 550px; overflow-y: auto;">
                            {!! $lead->original_content !!}
                        </div>
                    </div>

                    <div class="tab-pane fade" id="threadTabContent" role="tabpanel">
                        <div class="timeline p-2">
                            @forelse($conversation as $msg)
                                <div class="card mb-3 border-0 shadow-sm {{ $msg->direction === 'outgoing' ? 'bg-light border-start border-4 border-success' : 'border-start border-4 border-primary' }}">
                                    <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-2">
                                        <div>
                                            <span class="badge {{ $msg->direction === 'outgoing' ? 'bg-success' : 'bg-primary' }} me-2">{{ ucfirst($msg->direction) }}</span>
                                            <strong>{{ $msg->from_name }}</strong> &lt;{{ $msg->from_email }}&gt;
                                        </div>
                                        <small class="text-muted">{{ $msg->created_at->format('M d, Y H:i') }}</small>
                                    </div>
                                    <div class="card-body py-2">
                                        <h6 class="mb-1 text-muted">Subject: {{ $msg->subject }}</h6>
                                        <div class="p-2 border rounded bg-white mt-2" style="max-height: 250px; overflow-y: auto;">
                                            {!! $msg->body_html ?: nl2br(e($msg->body_text)) !!}
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-4 text-muted">No full thread history available yet.</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="tab-pane fade" id="attachmentsTabContent" role="tabpanel">
                        @if($lead->email && $lead->email->attachments->count() > 0)
                            <div class="list-group">
                                @foreach($lead->email->attachments as $att)
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fa-solid fa-file text-primary me-2"></i>
                                            <strong>{{ $att->filename }}</strong>
                                            <span class="text-muted small">({{ number_format($att->file_size / 1024, 1) }} KB)</span>
                                        </div>
                                        <span class="badge bg-secondary">{{ $att->mime_type }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-5 text-muted">
                                <i class="fa-solid fa-paperclip fa-2x mb-2 d-block"></i> No attachments with this email.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Mark as Not Relevant -->
<div class="modal fade" id="notLeadShowModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; border: 1px solid #e2e8f0;">
            <form method="POST" action="{{ route('shipment-leads.leads.mark-not-lead', $lead->id) }}">
                @csrf
                @method('DELETE')
                <div class="modal-header py-3 bg-light" style="border-radius: 12px 12px 0 0;">
                    <h6 class="modal-title fw-bold text-dark">
                        <i class="fa-solid fa-ban text-danger me-2"></i>Remove Item #{{ $lead->id }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <p class="small text-dark mb-2">Are you sure you want to remove this email from BI Manager?</p>
                    <div class="p-2 mb-3 rounded-2 bg-light border small text-muted">
                        <div><strong>Contact:</strong> <span class="text-dark fw-semibold">{{ $lead->customer_name }}</span></div>
                        <div><strong>Email:</strong> <span class="text-primary">{{ $lead->customer_email }}</span></div>
                        <div><strong>Subject:</strong> <span>{{ $lead->email_subject }}</span></div>
                    </div>
                    @php
                        $senderDomain = '';
                        if ($lead->customer_email && str_contains($lead->customer_email, '@')) {
                            $senderDomain = trim(substr(strrchr($lead->customer_email, '@'), 1));
                        }
                    @endphp
                    @if($senderDomain)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="exclude_domain" id="excludeDomainShow" value="1">
                            <label class="form-check-label small text-dark" for="excludeDomainShow">
                                Also blacklist domain <code class="fw-bold text-danger">{{ '@' . $senderDomain }}</code> in <strong>Excluded Domains</strong>.
                            </label>
                        </div>
                    @endif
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
@endsection
