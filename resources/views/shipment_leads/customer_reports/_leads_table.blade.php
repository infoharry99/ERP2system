<div class="table-responsive">
    <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
        <thead class="table-light">
            <tr>
                <th style="width: 110px;">Ref / Date</th>
                <th>Subject &amp; Summary</th>
                <th>Manufacturer / Part #</th>
                <th>Category</th>
                <th>Closing Date</th>
                <th>Mailbox</th>
                <th>BI Stage</th>
                <th class="text-center" style="width: 100px;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tabLeads as $lead)
                @php
                    $meta = $lead->stage_meta;
                    $rowNum = $tabLeads->count() - $loop->index;
                @endphp
                <tr>
                    <td>
                        <div class="fw-bold text-primary" style="font-size: 0.78rem;">
                            {{ $lead->rfq_reference ?: ('#' . $rowNum) }}
                        </div>
                        <div class="text-muted" style="font-size: 0.72rem;">
                            {{ $lead->inquiry_date ? $lead->inquiry_date->timezone('Europe/London')->format('d M Y H:i') : ($lead->created_at ? $lead->created_at->format('d M Y') : '-') }}
                        </div>
                    </td>

                    <td style="max-width: 340px;">
                        <a href="{{ route('shipment-leads.leads.show', $lead->id) }}" class="fw-bold text-dark text-decoration-none d-block text-truncate" title="{{ $lead->email_subject ?: ($lead->rawEmail?->subject ?? 'No Subject') }}">
                            {{ $lead->email_subject ?: ($lead->rawEmail?->subject ?? 'No Subject') }}
                        </a>
                        @if($lead->ai_summary)
                            <div class="text-muted text-truncate" style="font-size: 0.74rem;" title="{{ $lead->ai_summary }}">
                                {{ Str::limit(str_replace(["\r", "\n"], ' ', $lead->ai_summary), 95) }}
                            </div>
                        @endif
                    </td>

                    <td style="font-size: 0.76rem;">
                        <div class="fw-semibold text-dark">{{ $lead->manufacturer ?: '-' }}</div>
                        <div class="text-muted">
                            {{ $lead->part_number ?: ($lead->po_number ?: ($lead->so_number ?: '-')) }}
                            @if(($lead->line_items_count ?? 0) > 1)
                                <span class="badge bg-light text-primary border ms-1">{{ $lead->line_items_count }} items</span>
                            @endif
                        </div>
                    </td>

                    <td>
                        <span class="badge bg-light text-dark border" style="font-size: 0.72rem;">
                            {{ $lead->category_label }}
                        </span>
                    </td>

                    <td style="font-size: 0.76rem;">
                        {{ $lead->closing_date ?: '-' }}
                    </td>

                    <td style="font-size: 0.75rem;">
                        <span class="text-muted">{{ $lead->account?->email ?? '-' }}</span>
                    </td>

                    <td>
                        <span class="badge rounded-pill" style="background-color: {{ $meta['bg'] }}; color: {{ $meta['color'] }}; border: 1px solid {{ $meta['color'] }}30; font-size: 0.72rem;">
                            {{ $meta['short'] }}
                        </span>
                        @if($lead->is_replied)
                            <div class="text-success mt-1" style="font-size: 0.68rem;">
                                <i class="fa-solid fa-reply me-1"></i>Replied
                            </div>
                        @endif
                    </td>

                    <td class="text-center">
                        <a href="{{ route('shipment-leads.leads.show', $lead->id) }}" class="btn btn-outline-primary btn-sm px-2 py-1" style="border-radius: 6px; font-size: 0.74rem;">
                            <i class="fa-solid fa-eye me-1"></i>View
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                        {{ $emptyMessage ?? 'No interactions available.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
