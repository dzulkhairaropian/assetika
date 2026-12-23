<?php

namespace App\Support;

use App\Models\Asset;
use App\Models\AssetCheckout;
use App\Models\AssetPlacement;
use Illuminate\Support\Carbon;

final readonly class AssetTransactionRow
{
    public ?AssetCheckout $checkout;

    public ?AssetPlacement $placement;

    public ?Asset $asset;

    public string $tag;

    public ?string $model;

    public ?string $serial;

    public ?string $recipient;

    public ?string $department;

    public ?string $location;

    public ?string $issuedBy;

    public ?string $receivedBy;

    public ?Carbon $out;

    public ?Carbon $in;

    public ?Carbon $due;

    public string $kind;

    public ?string $notes;

    public ?string $returnNotes;

    public int $overdueDays;

    public function __construct(AssetCheckout|AssetPlacement $record)
    {
        $this->placement = $record instanceof AssetPlacement ? $record : null;
        $this->checkout = $record instanceof AssetCheckout ? $record : null;
        $this->asset = $record->asset;
        $this->due = $record->expected_return_date;
        if ($record instanceof AssetPlacement) {
            $snapshot = $record->handover_snapshot;
            $this->kind = $record->replaces_id ? 'Customer replacement' : 'Customer placement';
            $this->tag = $snapshot['tag'] ?? $this->asset?->asset_tag ?? 'Deleted asset';
            $this->model = $snapshot['model'] ?? $snapshot['device_name'] ?? null;
            $this->serial = $snapshot['serial'] ?? null;
            $this->recipient = $snapshot['customer'] ?? null;
            $this->location = $snapshot['site'] ?? null;
            $this->department = $this->asset?->department?->name;
            $this->issuedBy = $snapshot['issued_by'] ?? null;
            $this->receivedBy = $record->received_by;
            $this->out = $record->placed_at;
            $this->in = $record->returned_at;
            $this->notes = $record->notes;
            $this->returnNotes = $record->return_condition;
        } else {
            $this->kind = 'Employee checkout';
            $this->tag = $this->asset?->asset_tag ?? 'Deleted asset';
            $this->model = $this->asset?->product?->name ?? $this->asset?->device_name;
            $this->serial = $this->asset?->serial_number;
            $this->recipient = $record->checkedOutToUser?->name;
            $this->location = $record->location?->name;
            $this->department = $record->department?->name ?? $record->checkedOutToUser?->department?->name;
            $this->issuedBy = $record->checkedOutByUser?->name;
            $this->receivedBy = $record->checkedInByUser?->name;
            $this->out = $record->checked_out_at;
            $this->in = $record->checked_in_at;
            $this->notes = $record->checkout_notes;
            $this->returnNotes = $record->checkin_notes;
        }
        $this->overdueDays = ! $this->in && $this->due?->lt(today()) ? (int) $this->due->diffInDays(today()) : 0;
    }

    public function status(): string
    {
        return match (true) {
            $this->in !== null => 'Returned',
            $this->overdueDays > 0 => 'Overdue',
            default => 'Active',
        };
    }
}
