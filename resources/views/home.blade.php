<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BI Manager - RFQ &amp; Order Interaction Platform</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --gt-light-bg: #f8fafc;
            --gt-white: #ffffff;
            --gt-blue-border: #e2e8f0;
            --gt-primary: #0284c7;
            --gt-primary-hover: #0369a1;
            --gt-text-dark: #0f172a;
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: var(--gt-light-bg);
            color: var(--gt-text-dark);
            min-height: 100vh;
        }
        .public-navbar {
            background-color: #ffffff;
            border-bottom: 1px solid var(--gt-blue-border);
            padding: 0.75rem 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }
        .card-modern {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #ffffff;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .card-modern:hover { box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06) !important; }
        .clickable-card { cursor: pointer; text-decoration: none; display: block; color: inherit; }
        .clickable-card:hover { color: inherit; }
        .btn-primary {
            background-color: var(--gt-primary) !important;
            border-color: var(--gt-primary) !important;
            color: #ffffff !important;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-primary:hover { background-color: var(--gt-primary-hover) !important; }
        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 600;
        }
    </style>
</head>
<body>

    <nav class="public-navbar sticky-top">
        <div class="container-fluid px-lg-4 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <div class="rounded-3 d-flex align-items-center justify-content-center text-white" style="width: 38px; height: 38px; background: linear-gradient(135deg, #0284c7, #2563eb);">
                        <i class="fa-solid fa-handshake"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 1rem; line-height: 1.1;">BI Manager</div>
                        <div class="text-muted" style="font-size: 0.72rem;">Smart RFQ &amp; Order Interaction Platform</div>
                    </div>
                </a>
            </div>

            <div class="d-flex align-items-center gap-2 gap-md-3">
                <div class="d-none d-md-flex align-items-center gap-2 text-muted" style="font-size: 0.75rem;">
                    <span class="status-pill bg-light border text-dark">
                        <i class="fa-regular fa-clock text-primary me-1"></i>
                        {{ now()->timezone('Europe/London')->format('H:i') }} (UK)
                    </span>
                    <span class="status-pill bg-light border text-secondary">
                        <i class="fa-solid fa-arrows-rotate text-success me-1"></i>
                        Synced: {{ !empty($lastSyncTime) ? \Carbon\Carbon::parse($lastSyncTime)->timezone('Europe/London')->format('M d, H:i') : 'Just now' }}
                    </span>
                </div>

                @auth
                    <a href="{{ route('shipment-leads.dashboard') }}" class="btn btn-primary btn-sm px-3" style="font-size: 0.8125rem;">
                        <i class="fa-solid fa-gauge me-1"></i> Open BI Manager
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary btn-sm px-3" style="font-size: 0.8125rem;">
                        <i class="fa-solid fa-lock me-1"></i> Sign In to View Details
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container-fluid px-3 px-lg-4 py-3">

        <!-- Hero Notice -->
        <div class="card card-modern p-3 mb-3" style="background: linear-gradient(to right, #ffffff, #f0f9ff); border-left: 4px solid var(--gt-primary);">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold text-dark m-0" style="font-size: 1.05rem;">
                        <i class="fa-solid fa-handshake text-primary me-2"></i>BI Manager — Buyer &amp; Vendor RFQ Interaction Overview
                    </h5>
                    <p class="text-muted m-0 mt-1" style="font-size: 0.8rem;">
                        Simplify RFQ management, connect with verified vendors, compare quotations, and track approvals, PO/SO confirmations, and order updates.
                        <strong>Contact details and email contents require staff sign-in.</strong>
                    </p>
                </div>
                <div>
                    <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm px-3" style="font-size: 0.8rem;">
                        <i class="fa-solid fa-right-to-bracket me-1"></i> Staff Login
                    </a>
                </div>
            </div>
        </div>

        <!-- Primary KPI Cards -->
        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('shipment-leads.leads.index') }}" class="clickable-card h-100">
                    <div class="card card-modern shadow-sm h-100 p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Total Business Interactions</span>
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
                </a>
            </div>

            <div class="col-xl-3 col-md-6">
                <a href="{{ route('shipment-leads.leads.index', ['reply_status' => 'not_replied']) }}" class="clickable-card h-100">
                    <div class="card card-modern shadow-sm h-100 p-3" style="border-left: 3.5px solid #ef4444 !important;">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-uppercase text-danger fw-bold" style="font-size: 0.7rem;">Waiting For Reply</span>
                                <h3 class="fw-bold text-danger m-0 my-1" style="font-size: 1.75rem;">{{ number_format($notRepliedCount) }}</h3>
                                <div style="font-size: 0.75rem;">
                                    <span class="text-danger fw-semibold">Pending buyer/vendor response</span>
                                </div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #fee2e2; color: #ef4444;">
                                <i class="fa-solid fa-clock-rotate-left" style="font-size: 1.15rem;"></i>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-md-6">
                <a href="{{ route('shipment-leads.leads.index', ['lead_status' => 'quotation_sharing']) }}" class="clickable-card h-100">
                    <div class="card card-modern shadow-sm h-100 p-3" style="border-left: 3.5px solid #f59e0b !important;">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-uppercase text-warning fw-bold" style="font-size: 0.7rem;">Quotations Shared</span>
                                <h3 class="fw-bold text-dark m-0 my-1" style="font-size: 1.75rem;">{{ number_format($quotationSharingCount) }}</h3>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <span>{{ number_format($vendorQuotesCount) }} vendor quotes compared</span>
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
                <a href="{{ route('shipment-leads.leads.index', ['lead_status' => 'order_confirmation']) }}" class="clickable-card h-100">
                    <div class="card card-modern shadow-sm h-100 p-3" style="border-left: 3.5px solid #7c3aed !important;">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-uppercase fw-bold" style="font-size: 0.7rem; color: #7c3aed;">Confirmed Orders (PO/SO)</span>
                                <h3 class="fw-bold text-dark m-0 my-1" style="font-size: 1.75rem;">{{ number_format($orderConfirmationCount) }}</h3>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <span>{{ number_format($orderUpdatesCount) }} in order updates</span>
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

        <!-- 5-Step BI Manager Workflow Pipeline -->
        <div class="card card-modern shadow-sm mb-3 p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2.5">
                <div>
                    <h6 class="m-0 fw-bold text-dark" style="font-size: 0.88rem;">
                        <i class="fa-solid fa-diagram-project text-primary me-1.5"></i> BI Manager Procurement &amp; Order Lifecycle
                    </h6>
                    <span class="text-muted" style="font-size: 0.72rem;">End-to-end tracking from RFQ intake to quotation sharing, approval, PO/SO confirmation, and order updates</span>
                </div>
                <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">5-Step Workflow</span>
            </div>

            <div class="row g-2 text-center">
                @php
                    $workflowCards = [
                        ['key' => 'rfq', 'step' => 'STEP 1', 'title' => 'RFQ', 'sub' => 'Pricing requests', 'count' => $rfqCount, 'bg' => '#f0f9ff', 'border' => '#bae6fd', 'color' => '#0284c7', 'icon' => 'fa-file-circle-question'],
                        ['key' => 'quotation_sharing', 'step' => 'STEP 2', 'title' => 'Quotation Sharing', 'sub' => 'Price offers sent', 'count' => $quotationSharingCount, 'bg' => '#fffbeb', 'border' => '#fde68a', 'color' => '#d97706', 'icon' => 'fa-file-invoice-dollar'],
                        ['key' => 'quotation_approval', 'step' => 'STEP 3', 'title' => 'Quotation Approval', 'sub' => 'Offers accepted', 'count' => $quotationApprovalCount, 'bg' => '#ecfdf5', 'border' => '#a7f3d0', 'color' => '#059669', 'icon' => 'fa-thumbs-up'],
                        ['key' => 'order_confirmation', 'step' => 'STEP 4', 'title' => 'Order Confirmation', 'sub' => 'PO & SO issued', 'count' => $orderConfirmationCount, 'bg' => '#f5f3ff', 'border' => '#ddd6fe', 'color' => '#7c3aed', 'icon' => 'fa-file-signature'],
                        ['key' => 'order_updates', 'step' => 'STEP 5', 'title' => 'Order Updates', 'sub' => 'Dispatch & payment', 'count' => $orderUpdatesCount, 'bg' => '#f0fdfa', 'border' => '#99f6e4', 'color' => '#0f766e', 'icon' => 'fa-truck-fast'],
                    ];
                @endphp
                @foreach($workflowCards as $wc)
                    <div class="col-lg col-md-4 col-6">
                        <a href="{{ route('shipment-leads.leads.index', ['lead_status' => $wc['key']]) }}" class="clickable-card h-100">
                            <div class="p-2.5 rounded-3 border h-100" style="background: {{ $wc['bg'] }}; border-color: {{ $wc['border'] }} !important;">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="badge bg-white border px-2 py-0.5" style="font-size: 0.65rem; font-weight: 700; color: {{ $wc['color'] }};">{{ $wc['step'] }}</span>
                                    <i class="fa-solid {{ $wc['icon'] }}" style="font-size: 0.85rem; color: {{ $wc['color'] }};"></i>
                                </div>
                                <div class="fw-bold" style="font-size: 0.72rem; text-transform: uppercase; color: {{ $wc['color'] }};">{{ $wc['title'] }}</div>
                                <h4 class="fw-bold text-dark my-1">{{ number_format($wc['count']) }}</h4>
                                <span class="text-muted" style="font-size: 0.7rem;">{{ $wc['sub'] }}</span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Charts -->
        <div class="row g-3 mb-3">
            <div class="col-lg-8">
                <div class="card card-modern shadow-sm p-3 h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2.5 border-bottom pb-2">
                        <div>
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.88rem;">
                                <i class="fa-solid fa-chart-line text-primary me-1"></i> RFQ Intake vs. Response Trend (Last 14 Days)
                            </h6>
                            <span class="text-muted" style="font-size: 0.72rem;">Daily incoming business interactions vs responses dispatched</span>
                        </div>
                    </div>
                    <div style="height: 240px; position: relative;">
                        <canvas id="publicLeadVolumeChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-modern shadow-sm p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                        <div>
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.88rem;">
                                <i class="fa-solid fa-chart-pie text-primary me-1"></i> Stage Distribution
                            </h6>
                            <span class="text-muted" style="font-size: 0.72rem;">Across all 5 BI Manager workflow stages</span>
                        </div>
                    </div>
                    <div style="height: 175px; width: 100%; position: relative;">
                        <canvas id="publicLeadStageChart"></canvas>
                        <div class="position-absolute top-50 start-50 translate-middle text-center" style="pointer-events: none;">
                            <div class="fw-bold text-dark fs-4 m-0" style="line-height: 1;">{{ number_format($totalLeads) }}</div>
                            <span class="text-muted" style="font-size: 0.65rem; text-transform: uppercase;">Total</span>
                        </div>
                    </div>
                    <div class="w-100 mt-2.5 d-flex flex-column gap-1">
                        @foreach($workflowCards as $wc)
                            <div class="d-flex justify-content-between align-items-center px-2 py-1 rounded bg-light" style="font-size: 0.74rem;">
                                <span class="fw-semibold text-dark"><span class="d-inline-block rounded-circle me-1.5" style="width: 8px; height: 8px; background: {{ $wc['color'] }};"></span> {{ $wc['title'] }}</span>
                                <span class="fw-bold" style="color: {{ $wc['color'] }};">{{ number_format($wc['count']) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Product & Procurement Category Breakdown -->
        <div class="card card-modern shadow-sm p-3 mb-3">
            <div class="mb-2.5">
                <h6 class="fw-bold text-dark m-0" style="font-size: 0.88rem;">
                    <i class="fa-solid fa-boxes-packing text-primary me-1"></i> Procurement Category Breakdown
                </h6>
                <span class="text-muted" style="font-size: 0.72rem;">Distribution across Electrical, Mechanical, Instrumentation, Safety &amp; Fire, and Industrial Spare Parts</span>
            </div>
            <div class="row g-3">
                @foreach($categoryCounts as $cat => $cnt)
                    @php $percent = $totalLeads > 0 ? round(($cnt / $totalLeads) * 100, 1) : 0; @endphp
                    <div class="col-md-4 col-sm-6">
                        <div class="p-2.5 rounded bg-light border">
                            <div class="d-flex justify-content-between align-items-center mb-1.5" style="font-size: 0.78rem;">
                                <span class="fw-semibold text-dark">{{ $cat }}</span>
                                <span class="text-muted fw-bold">{{ number_format($cnt) }} ({{ $percent }}%)</span>
                            </div>
                            <div class="progress" style="height: 6px; background-color: #e2e8f0; border-radius: 9999px;">
                                <div class="progress-bar rounded-pill bg-primary" role="progressbar" style="width: {{ $percent }}%;"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Auth Notice -->
        <div class="card card-modern shadow-sm p-3 p-md-4 mb-3" style="border: 1px dashed #cbd5e1; background: #ffffff;">
            <div class="row align-items-center g-3">
                <div class="col-md-8">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background: #fef2f2; color: #ef4444;">
                            <i class="fa-solid fa-lock" style="font-size: 1.25rem;"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark m-0" style="font-size: 0.95rem;">
                                Buyer/Vendor Emails, Line Items &amp; Vendor Quotes are Protected
                            </h6>
                            <p class="text-muted m-0 mt-1" style="font-size: 0.8rem; line-height: 1.5;">
                                There are currently <strong class="text-danger">{{ number_format($notRepliedCount) }}</strong> interactions awaiting reply.
                                Sign in to inspect line items, part numbers, datasheets, compare vendor quotes, and manage PO/SO confirmations.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="{{ route('login') }}" class="btn btn-primary px-4 py-2" style="font-size: 0.875rem;">
                        <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In to View Details
                    </a>
                </div>
            </div>
        </div>

    </main>

    <footer class="container-fluid px-3 px-lg-4 py-3 text-center text-muted border-top bg-white" style="font-size: 0.75rem;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>&copy; {{ date('Y') }} BI Manager — Smart RFQ &amp; Order Interaction Platform.</span>
            <div class="d-flex align-items-center gap-3">
                <span>Timezone: <strong>Europe/London (UK)</strong></span>
                <a href="{{ route('login') }}" class="text-decoration-none text-primary fw-semibold">Staff Login</a>
            </div>
        </div>
    </footer>

    <script>
        Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, -apple-system, sans-serif";
        Chart.defaults.font.size = 11;
        Chart.defaults.color = "#64748b";

        const ctxTrend = document.getElementById('publicLeadVolumeChart').getContext('2d');
        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: {!! json_encode($dates) !!},
                datasets: [
                    {
                        label: 'RFQs / Interactions',
                        data: {!! json_encode($leadsByDayCounts) !!},
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(2, 132, 199, 0.12)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35
                    },
                    {
                        label: 'Replies Dispatched',
                        data: {!! json_encode($repliedByDayCounts) !!},
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.10)',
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

        const ctxStage = document.getElementById('publicLeadStageChart').getContext('2d');
        new Chart(ctxStage, {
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
    </script>
</body>
</html>
