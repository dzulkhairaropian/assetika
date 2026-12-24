<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GaAssetAssignment extends Model
{
    protected $fillable = [
        'asset_id',
        'user_id',
        'checked_out_by_user_id',
        'supervisor_user_id',
        'checked_in_by_user_id',
        'assigned_at',
        'returned_at',
        'checkout_evidence',
        'checkin_evidence',
        'condition_on_return',
        'checkin_notes',
        'notes',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (self $assignment) {
            $number = 'HANDOVER-GA/'.$assignment->assigned_at->format('Ym').'/'.str_pad((string) $assignment->id, 4, '0', STR_PAD_LEFT);
            DB::table('ga_asset_assignments')->where('id', $assignment->id)->update(['handover_number' => $number]);
            $assignment->handover_number = $number;
        });
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(GaAsset::class, 'asset_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function checkedOutByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by_user_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_user_id');
    }

    public function checkedInByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by_user_id');
    }

    public function getCheckoutEvidenceUrl(): ?string
    {
        if (! $this->checkout_evidence) {
            return null;
        }

        return Storage::disk('public')->url($this->checkout_evidence);
    }

    public function getCheckinEvidenceUrl(): ?string
    {
        if (! $this->checkin_evidence) {
            return null;
        }

        return Storage::disk('public')->url($this->checkin_evidence);
    }
}
