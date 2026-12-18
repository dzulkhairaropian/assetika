<?php

namespace App\Exports;

use App\Models\Ticket;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TicketsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    use Exportable;

    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = Ticket::visibleTo(auth()->user())->with([
            'ticketType',
            'requesterUser',
            'requesterCompany',
            'requesterDepartment',
            'ticketCategory',
            'ticketSubcategory',
            'priority',
            'status',
            'slaStatus',
            'assignedTo',
            'createdBy',
            'asset',
        ]);

        $query->filter($this->filters)->forTab($this->filters['tab'] ?? null, auth()->id());

        if (! empty($this->filters['year']) && $this->filters['year'] !== 'all') {
            $query->whereYear('created_at', $this->filters['year']);
        }
        if (! empty($this->filters['month']) && $this->filters['month'] !== 'all') {
            $query->whereMonth('created_at', $this->filters['month']);
        }

        return $query->latest('request_date');
    }

    public function headings(): array
    {
        return [
            'Ticket Key',
            'Type',
            'Created Date',
            'Request Date',
            'Requester Name',
            'Requester Email',
            'Company',
            'Department',
            'Category',
            'Subcategory',
            'Priority',
            'Status',
            'SLA Status',
            'Assigned To',
            'Created By',
            'Linked Asset',
            'Problem Description',
            'Resolution Notes',
            'Completed Date',
            'Estimated Hours',
            'Actual Hours',
        ];
    }

    public function map($ticket): array
    {
        return [
            $ticket->request_id,
            $ticket->ticketType?->name ?? 'REQ',
            $ticket->created_at?->format('Y-m-d H:i'),
            $ticket->request_date?->format('Y-m-d'),
            $ticket->requester_name ?? $ticket->requesterUser?->name,
            $ticket->requester_email ?? $ticket->requesterUser?->email,
            $ticket->requesterCompany?->name ?? '-',
            $ticket->requesterDepartment?->name ?? '-',
            $ticket->ticketCategory?->name ?? '-',
            $ticket->ticketSubcategory?->name ?? '-',
            $ticket->priority?->name ?? '-',
            $ticket->status?->name ?? '-',
            $ticket->slaStatus?->name ?? '-',
            $ticket->assignedTo?->name ?? 'Unassigned',
            $ticket->createdBy?->name ?? '-',
            $ticket->asset ? "[{$ticket->asset->asset_tag}] {$ticket->asset->device_name}" : '-',
            $ticket->problem_description,
            $ticket->resolution_notes,
            $ticket->completed_date?->format('Y-m-d'),
            $ticket->estimated_hours,
            $ticket->actual_hours,
        ];
    }
}
