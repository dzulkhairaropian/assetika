<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Ticket extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'request_id',
        'subject',
        'ticket_type_id',
        'requester_user_id',
        'request_date',
        'request_time',
        'requester_name',
        'requester_email',
        'requester_company_id',
        'requester_department_id',
        'asset_id',
        'asset_placement_id',
        'placement_event',
        'ticket_category_id',
        'ticket_subcategory_id',
        'priority_id',
        'label_id',
        'source_id',
        'problem_description',
        'assigned_to_id',
        'created_by_id',
        'completed_date',
        'completed_time',
        'first_responded_at',
        'response_time_minutes',
        'resolution_time_hours',
        'resolution_notes',
        'status_id',
        'sla_status_id',
        'sla_due_at',
        'internal_notes',
        'estimated_hours',
        'actual_hours',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'request_time' => 'datetime', // Cast to datetime to use time functions
            'completed_date' => 'date',
            'completed_time' => 'datetime',
            'first_responded_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'response_time_minutes' => 'integer',
            'resolution_time_hours' => 'decimal:2',
            'estimated_hours' => 'decimal:2',
            'actual_hours' => 'decimal:2',
        ];
    }

    /**
     * Display title / subject with graceful fallback.
     */
    public function getDisplaySubjectAttribute(): string
    {
        if (! empty($this->subject)) {
            return $this->subject;
        }

        $desc = (string) ($this->problem_description ?? '');
        $firstLine = trim(strtok($desc, "\r\n") ?: $desc);

        return Str::limit($firstLine ?: ('Ticket #'.$this->request_id), 80);
    }

    /**
     * Full completed timestamp combining completed_date and completed_time.
     */
    public function getCompletedAtAttribute(): ?Carbon
    {
        if (! $this->completed_date) {
            return null;
        }

        $dateStr = $this->completed_date->format('Y-m-d');
        $timeStr = $this->completed_time ? $this->completed_time->format('H:i:s') : '00:00:00';

        return Carbon::parse("{$dateStr} {$timeStr}");
    }

    /**
     * Whether the ticket has breached its SLA resolution target.
     * Uses sla_due_at (computed from sla_policies) with a legacy 3-day fallback.
     */
    public function isSlaOverdue(): bool
    {
        if ($this->status?->is_closed || $this->status?->is_paused) {
            return false;
        }

        if ($this->sla_due_at) {
            return now()->gt($this->sla_due_at);
        }

        return $this->created_at !== null && $this->created_at->diffInDays(now()) >= 3;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['it_admin', 'super_admin'])) {
            return $query;
        }

        return $query->where(fn ($tickets) => $tickets->where('requester_user_id', $user->id)
            ->orWhere('created_by_id', $user->id));
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('request_id', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('problem_description', 'like', $like)
                    ->orWhere('requester_name', 'like', $like)
                    ->orWhere('requester_email', 'like', $like);
            });
        }

        foreach ([
            'status_id' => 'status_id',
            'priority_id' => 'priority_id',
            'assigned_to_id' => 'assigned_to_id',
            'created_by_id' => 'created_by_id',
            'company_id' => 'requester_company_id',
            'department_id' => 'requester_department_id',
        ] as $key => $column) {
            if ($ids = array_filter((array) ($filters[$key] ?? []))) {
                $query->whereIn($column, $ids);
            }
        }

        $categories = array_filter((array) ($filters['ticket_category_id'] ?? $filters['category_id'] ?? []));
        if ($categories) {
            $query->where(function ($q) use ($categories) {
                $q->whereIn('ticket_category_id', array_diff($categories, ['general']));
                if (in_array('general', $categories, true)) {
                    $q->orWhereNull('ticket_category_id');
                }
            });
        }

        $start = $filters['start_date'] ?? $filters['from_date'] ?? $filters['created_from'] ?? null;
        $end = $filters['end_date'] ?? $filters['to_date'] ?? $filters['created_to'] ?? null;
        if ($start || $end) {
            $columns = match ($filters['date_type'] ?? null) {
                'request_date' => ['request_date'],
                'both' => ['created_at', 'request_date'],
                default => ['created_at'],
            };
            // A single date must satisfy both bounds, even when either date can match.
            $query->where(function ($dates) use ($columns, $start, $end) {
                foreach ($columns as $column) {
                    $dates->orWhere(function ($range) use ($column, $start, $end) {
                        if ($start) {
                            $range->whereDate($column, '>=', $start);
                        }
                        if ($end) {
                            $range->whereDate($column, '<=', $end);
                        }
                    });
                }
            });
        }

        return $query;
    }

    public function scopeForTab(Builder $query, ?string $tab, int $userId): Builder
    {
        return match ($tab) {
            'assigned_to_me', 'my_assigned' => $query->where('assigned_to_id', $userId)->forTab('open', $userId),
            'unassigned' => $query->whereNull('assigned_to_id')->forTab('open', $userId),
            'created_today', 'today' => $query->whereDate('created_at', today()),
            'new', 'in_progress', 'pending' => $query->whereHas('status', fn ($q) => $q->where('name', Str::headline($tab))),
            'open' => $query->whereHas('status', fn ($q) => $q->where('is_closed', false)),
            'closed' => $query->whereHas('status', fn ($q) => $q->whereIn('name', ['Resolved', 'Closed'])->orWhere('is_closed', true)),
            default => $query,
        };
    }

    // Relationships
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    public function requesterUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function requesterCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'requester_company_id');
    }

    public function requesterDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'requester_department_id');
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(AssetPlacement::class, 'asset_placement_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function ticketCategory(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'ticket_category_id');
    }

    public function ticketSubcategory(): BelongsTo
    {
        return $this->belongsTo(TicketSubcategory::class, 'ticket_subcategory_id');
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class);
    }

    public function label(): BelongsTo
    {
        return $this->belongsTo(Label::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(TicketStatus::class, 'status_id');
    }

    public function slaStatus(): BelongsTo
    {
        return $this->belongsTo(SlaStatus::class, 'sla_status_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }

    public function projectTasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class);
    }
}
