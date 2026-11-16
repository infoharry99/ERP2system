@extends('shipment_leads.layouts.app')

@section('title', 'BI Manager Dashboard')
@section('page_title', 'BI Manager Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h6 class="m-0 fw-bold text-dark" style="font-size: 0.95rem;">
            BI Manager — RFQ, Quotation &amp; Order Analytics
        </h6>
        <p class="text-muted m-0" style="font-size: 0.78rem;">
            Track RFQs, vendor quotation comparisons, approvals, PO/SO confirmations, and order updates.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('shipment-leads.leads.index', ['reply_status' => 'not_replied']) }}" class="btn btn-outline-danger btn-sm px-3" style="border-radius: 8px; font-size: 0.8125rem; font-weight: 600;">
            <i class="fa-solid fa-clock-rotate-left me-1"></i> Awaiting Reply ({{ number_format($notRepliedCount) }})
        </a>
        <a href="{{ route('shipment-leads.leads.index') }}" class="btn btn-primary btn-sm px-3" style="border-radius: 8px; font-size: 0.8125rem; font-weight: 600;">
            <i class="fa-solid fa-table-list me-1"></i> Open All Interactions
        </a>
    </div>
</div>

<!-- Row 1: Primary KPIs -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-md-6">
        <div class="card card-modern shadow-sm h-100 p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Total Interactions</span>
                    <h3 class="fw-bold text-dark m-0 my-1" style="font-size: 1.75rem;">{{ number_format($totalLeads) }}</h3>
                    <div class="text-muted" style="font-size: 0.75rem;">
                        <span class="badge bg-light text-primary border me-1">+{{ number_format($newToday) }} today</span>
                        <span>{{ number_format($thisWeek) }} this week</span>
                    </div>
                </div>
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #e0f2fe; color: #0284c7;">
                    <i class="fa-solid fa-layer-group" style="font-size: 1.15rem;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card card-modern shadow-sm h-100 p-3" style="border-left: 3.5px solid #ef4444 !important;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-uppercase text-danger fw-bold" style="font-size: 0.7rem;">Waiting For Reply</span>
                    <h3 class="fw-bold text-danger m-0 my-1" style="font-size: 1.75rem;">{{ number_format($notRepliedCount) }}</h3>
                    <div style="font-size: 0.75rem;">
                        <a href="{{ route('shipment-leads.leads.index', ['reply_status' => 'not_replied']) }}" class="text-danger text-decoration-none fw-semibold">
                            Requires action <i class="fa-solid fa-arrow-right ms-0.5" style="font-size: 0.65rem;"></i>
                        </a>
                    </div>
                </div>
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #fee2e2; color: #ef4444;">
                    <i class="fa-solid fa-clock-rotate-left" style="font-size: 1.15rem;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <a href="{{ route('shipment-leads.leads.index', ['lead_status' => 'quotation_sharing']) }}" class="text-decoration-none">
            <div class="card card-modern shadow-sm h-100 p-3" style="border-left: 3.5px solid #f59e0b !important;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-uppercase text-warning fw-bold" style="font-size: 0.7rem;">Quotations Shared</span>
                        <h3 class="fw-bold text-dark m-0 my-1" style="font-size: 1.75rem;">{{ number_format($quotationSharingCount) }}</h3>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            <span>{{ number_format($vendorQuotesCount) }} vendor quotes logged</span>
                        </div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #fef3c7; color: #d97706;">
                        <i class="fa-solid fa-file-invoice-dollar" style="font-size: 1.15rem;"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-md-6">
        <a href="{{ route('shipment-leads.leads.index', ['lead_status' => 'order_confirmation']) }}" class="text-decoration-none">
            <div class="card card-modern shadow-sm h-100 p-3" style="border-left: 3.5px solid #7c3aed !important;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-uppercase fw-bold" style="font-size: 0.7rem; color: #7c3aed;">Confirmed Orders (PO/SO)</span>
                        <h3 class="fw-bold text-dark m-0 my-1" style="font-size: 1.75rem;">{{ number_format($orderConfirmationCount) }}</h3>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            <span>{{ number_format($orderUpdatesCount) }} order updates</span>
                        </div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #ede9fe; color: #7c3aed;">
                        <i class="fa-solid fa-file-signature" style="font-size: 1.15rem;"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- 5-Step BI Manager Funnel -->
<div class="card card-modern shadow-sm mb-3 p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2.5">
        <div>
            <h6 class="m-0 fw-bold text-dark" style="font-size: 0.88rem;">
                <i class="fa-solid fa-diagram-project text-primary me-1.5"></i> BI Manager 5-Step Workflow Funnel
            </h6>
            <span class="text-muted" style="font-size: 0.72rem;">RFQ &rarr; Quotation Sharing &rarr; Quotation Approval &rarr; Final Order Confirmation (PO/SO) &rarr; Order Updates</span>
        </div>
        <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">UK London Time</span>
    </div>

    <div class="row g-2 align-items-center text-center">
        @php
            $funnel = [
                ['key' => 'rfq', 'step' => 'STEP 1', 'title' => 'RFQ', 'sub' => 'Requests for quote', 'count' => $rfqCount, 'bg' => '#f0f9ff', 'border' => '#bae6fd', 'color' => '#0284c7', 'icon' => 'fa-file-circle-question'],
                ['key' => 'quotation_sharing', 'step' => 'STEP 2', 'title' => 'Quotation Sharing', 'sub' => 'Offers shared', 'count' => $quotationSharingCount, 'bg' => '#fffbeb', 'border' => '#fde68a', 'color' => '#d97706', 'icon' => 'fa-file-invoice-dollar'],
                ['key' => 'quotation_approval', 'step' => 'STEP 3', 'title' => 'Quotation Approval', 'sub' => 'Accepted quotes', 'count' => $quotationApprovalCount, 'bg' => '#ecfdf5', 'border' => '#a7f3d0', 'color' => '#059669', 'icon' => 'fa-thumbs-up'],
                ['key' => 'order_confirmation', 'step' => 'STEP 4', 'title' => 'Order Confirmation', 'sub' => 'PO & SO confirmed', 'count' => $orderConfirmationCount, 'bg' => '#f5f3ff', 'border' => '#ddd6fe', 'color' => '#7c3aed', 'icon' => 'fa-file-signature'],
                ['key' => 'order_updates', 'step' => 'STEP 5', 'title' => 'Order Updates', 'sub' => 'Dispatch & payment', 'count' => $orderUpdatesCount, 'bg' => '#f0fdfa', 'border' => '#99f6e4', 'color' => '#0f766e', 'icon' => 'fa-truck-fast'],
            ];
        @endphp
        @foreach($funnel as $step)
            <div class="col-lg col-md-4 col-6">
                <a href="{{ route('shipment-leads.leads.index', ['lead_status' => $step['key']]) }}" class="text-decoration-none">
                    <div class="p-2.5 rounded-3 border h-100" style="background: {{ $step['bg'] }}; border-color: {{ $step['border'] }} !important;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="badge bg-white border px-2 py-0.5" style="font-size: 0.65rem; font-weight: 700; color: {{ $step['color'] }};">{{ $step['step'] }}</span>
                            <i class="fa-solid {{ $step['icon'] }}" style="font-size: 0.85rem; color: {{ $step['color'] }};"></i>
                        </div>
                        <div class="fw-bold" style="font-size: 0.7rem; text-transform: uppercase; color: {{ $step['color'] }};">{{ $step['title'] }}</div>
                        <h4 class="fw-bold text-dark my-1">{{ number_format($step['count']) }}</h4>
                        <span class="text-muted" style="font-size: 0.7rem;">{{ $step['sub'] }}</span>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</div>

<!-- Row 3: Charts -->
<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card card-modern shadow-sm h-100">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-2.5 px-3 border-bottom">
                <div>
                    <span class="fw-bold text-dark" style="font-size: 0.88rem;">
                        <i class="fa-solid fa-chart-line text-primary me-1.5"></i> RFQ Intake vs. Response Trend (Last 14 Days)
                    </span>
                </div>
            </div>
            <div class="card-body p-3">
                <div style="height: 240px; position: relative;">
                    <canvas id="chartLeadsByDay"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-modern shadow-sm h-100">
            <div class="card-header bg-white py-2.5 px-3 border-bottom">
                <span class="fw-bold text-dark" style="font-size: 0.88rem;">
                    <i class="fa-solid fa-chart-pie text-primary me-1.5"></i> Stage Distribution
                </span>
            </div>
            <div class="card-body p-3 d-flex flex-column align-items-center justify-content-between">
                <div style="height: 175px; width: 100%; position: relative;">
                    <canvas id="chartLeadStageConversion"></canvas>
                    <div class="position-absolute top-50 start-50 translate-middle text-center" style="pointer-events: none;">
                        <div class="fw-bold text-dark fs-4 m-0" style="line-height: 1;">{{ number_format($totalLeads) }}</div>
                        <span class="text-muted" style="font-size: 0.65rem; text-transform: uppercase;">Total</span>
                    </div>
                </div>
                <div class="w-100 mt-2.5 d-flex flex-column gap-1">
                    @foreach($funnel as $step)
                        <div class="d-flex justify-content-between align-items-center px-2 py-1 rounded bg-light" style="font-size: 0.74rem;">
                            <span class="fw-semibold text-dark"><span class="d-inline-block rounded-circle me-1.5" style="width: 8px; height: 8px; background: {{ $step['color'] }};"></span> {{ $step['title'] }}</span>
                            <span class="fw-bold" style="color: {{ $step['color'] }};">{{ number_format($step['count']) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 4: Mailbox & Category Distribution -->
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card card-modern shadow-sm h-100">
            <div class="card-header bg-white py-2 px-3">
                <span class="fw-bold text-dark" style="font-size: 0.85rem;">
                    <i class="fa-solid fa-inbox text-info me-1.5"></i> Interactions by Mailbox
                </span>
            </div>
            <div class="card-body p-3">
                <canvas id="chartMailboxes" height="140"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-modern shadow-sm h-100">
            <div class="card-header bg-white py-2 px-3">
                <span class="fw-bold text-dark" style="font-size: 0.85rem;">
                    <i class="fa-solid fa-boxes-packing text-primary me-1.5"></i> Product &amp; Procurement Categories
                </span>
            </div>
            <div class="card-body p-3 d-flex align-items-center justify-content-center">
                <canvas id="chartCategories" height="140"></canvas>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, -apple-system, sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = "#64748b";

    new Chart(document.getElementById('chartLeadsByDay').getContext('2d'), {
        type: 'line',
        data: {
            labels: {!! json_encode($dates) !!},
            datasets: [
                {
                    label: 'RFQs / Interactions',
                    data: {!! json_encode($leadsByDayCounts) !!},
                    borderColor: '#0284c7',
                    backgroundColor: 'rgba(2, 132, 199, 0.14)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35
                },
                {
                    label: 'Replies Sent',
                    data: {!! json_encode($repliedByDayCounts) !!},
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }
            }
        }
    });

    new Chart(document.getElementById('chartLeadStageConversion').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['RFQ', 'Quotation Sharing', 'Quotation Approval', 'Order Confirmation', 'Order Updates'],
            datasets: [{
                data: [
                    {{ (int)$rfqCount }},
                    {{ (int)$quotationSharingCount }},
                    {{ (int)$quotationApprovalCount }},
                    {{ (int)$orderConfirmationCount }},
                    {{ (int)$orderUpdatesCount }}
                ],
                backgroundColor: ['#0284c7', '#d97706', '#059669', '#7c3aed', '#0f766e'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            cutout: '72%'
        }
    });

    new Chart(document.getElementById('chartMailboxes'), {
        type: 'bar',
        data: {
            labels: {!! json_encode(array_keys($mailboxData)) !!},
            datasets: [{
                label: 'Interactions',
                data: {!! json_encode(array_values($mailboxData)) !!},
                backgroundColor: '#0284c7',
                borderRadius: 6,
                maxBarThickness: 24
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { ticks: { precision: 0 } } }
        }
    });

    new Chart(document.getElementById('chartCategories'), {
        type: 'doughnut',
        data: {
            labels: {!! json_encode(array_keys($categoryCounts)) !!},
            datasets: [{
                data: {!! json_encode(array_values($categoryCounts)) !!},
                backgroundColor: ['#0284c7', '#6366f1', '#0d9488', '#ef4444', '#f59e0b', '#8b5cf6', '#94a3b8'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 8, font: { size: 10 } } } },
            cutout: '60%'
        }
    });
</script>
@endpush
