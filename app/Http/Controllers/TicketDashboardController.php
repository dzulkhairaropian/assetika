<?php

namespace App\Http\Controllers;

use App\Helpers\AppSetting;
use App\Models\Category;
use App\Models\Priority;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketStatus;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TicketDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $filterStatusId = $request->get('status_id');
        $filterPriorityId = $request->get('priority_id');
        $filterCategoryId = $request->get('category_id');
        $filterYear = $request->get('year');
        $filterMonth = $request->get('month');

        $tickets = Ticket::visibleTo($user)->filter([
            'status_id' => $filterStatusId,
            'priority_id' => $filterPriorityId,
            'ticket_category_id' => $filterCategoryId,
        ]);
        if ($filterYear && $filterYear !== 'all') {
            $tickets->whereYear('created_at', $filterYear);
        }
        if ($filterMonth && $filterMonth !== 'all') {
            $tickets->whereMonth('created_at', $filterMonth);
        }

        $statuses = TicketStatus::all();
        $openStatusIds = $statuses->where('is_closed', false)->pluck('id');
        $completedStatusIds = $statuses->where('is_closed', true)->pluck('id');
        $open = (clone $tickets)->whereIn('status_id', $openStatusIds);
        $closed = (clone $tickets)->whereIn('status_id', $completedStatusIds);
        $totalTickets = $tickets->count();
        $openTickets = $open->count();
        $resolved = $closed->count();
        $unassigned = (clone $tickets)->whereNull('assigned_to_id')->count();
        $openUnassigned = (clone $open)->whereNull('assigned_to_id')->count();
        $avgResolution = $closed->avg('resolution_time_hours');
        $avgResponse = $tickets->avg('response_time_minutes');
        $myTickets = (clone $tickets)->where('assigned_to_id', $user->id)->count();
        $myOpenTickets = (clone $open)->where('assigned_to_id', $user->id)->count();
        $ticketTimeframes = $this->timeframes($tickets);

        $recentTickets = (clone $tickets)->with(['priority', 'status', 'assignedTo.department', 'category', 'ticketCategory', 'asset.product.brand', 'requesterDepartment', 'requesterUser.department'])
            ->latest()
            ->limit(8)
            ->get();

        $priorities = Priority::all();
        $categories = TicketCategory::where('is_active', true)->orderBy('name')->get();

        $chartFilter = function ($query, string $yearParam, string $monthParam) use ($request) {

            $year = $request->get($yearParam);
            $month = $request->get($monthParam);

            if ($year && $year !== 'all') {
                $query->whereYear('created_at', $year);
            }
            if ($month && $month !== 'all') {
                $query->whereMonth('created_at', $month);
            }

            return $query;
        };

        $statusQuery = (clone $tickets)->select('status_id', DB::raw('count(*) as count'));
        $statusQuery = $chartFilter($statusQuery, 'status_year', 'status_month');
        $ticketsByStatus = $statusQuery->groupBy('status_id')->pluck('count', 'status_id');

        $statusesKeyed = $statuses->keyBy('id');
        $palette = ['#3b82f6', '#22c55e', '#f97316', '#06b6d4', '#8b5cf6', '#ef4444'];
        $colors = [];
        $i = 0;
        foreach ($ticketsByStatus->keys() as $id) {
            $statusObj = $statusesKeyed[$id] ?? null;
            $color = $this->statusColor($statusObj?->color ?? '', $statusObj?->name ?? '');
            if ($color === '#64748b') {
                $color = $palette[$i % count($palette)];
            }
            $colors[] = $color;
            $i++;
        }

        $chartStatusData = [
            'labels' => $ticketsByStatus->keys()->map(fn ($id) => $statusesKeyed[$id]?->name ?? 'Unknown')->values()->toArray(),
            'data' => $ticketsByStatus->values()->toArray(),
            'colors' => $colors,
        ];

        $priorityQuery = (clone $tickets)->select('priority_id', DB::raw('count(*) as count'));
        $priorityQuery = $chartFilter($priorityQuery, 'priority_year', 'priority_month');
        $ticketsByPriority = $priorityQuery->groupBy('priority_id')
            ->orderByDesc(DB::raw('count(*)'))
            ->pluck('count', 'priority_id');

        $prioritiesKeyed = $priorities->keyBy('id');
        $priorityChart = [
            'labels' => $ticketsByPriority->keys()->map(fn ($id) => $prioritiesKeyed[$id]?->name ?? 'Unknown')->values()->toArray(),
            'data' => $ticketsByPriority->values()->toArray(),
        ];

        $catQuery = (clone $tickets)->select('ticket_category_id')
            ->selectRaw('CASE WHEN ticket_category_id IS NULL THEN category_id END AS legacy_category_id, count(*) AS total')
            ->where(function ($q) {
                $q->whereNotNull('ticket_category_id')->orWhereNotNull('category_id');
            });
        $catQuery = $chartFilter($catQuery, 'category_year', 'category_month');
        $ticketsByCategory = $catQuery->groupBy('ticket_category_id', 'legacy_category_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
        $ticketCatNames = TicketCategory::whereIn('id', $ticketsByCategory->pluck('ticket_category_id'))->pluck('name', 'id');
        $assetCatNames = Category::whereIn('id', $ticketsByCategory->pluck('legacy_category_id'))->pluck('name', 'id');
        $categoryChart = [
            'labels' => $ticketsByCategory->map(fn ($row) => $ticketCatNames[$row->ticket_category_id]
                ?? $assetCatNames[$row->legacy_category_id] ?? 'General')->all(),
            'data' => $ticketsByCategory->pluck('total')->all(),
        ];

        $typeQuery = (clone $tickets)->select('ticket_type_id', DB::raw('count(*) as count'))->whereNotNull('ticket_type_id');
        $typeQuery = $chartFilter($typeQuery, 'type_year', 'type_month');
        $ticketsByType = $typeQuery->groupBy('ticket_type_id')
            ->orderByDesc(DB::raw('count(*)'))
            ->pluck('count', 'ticket_type_id');

        $ticketTypes = TicketType::all()->keyBy('id');
        $typeChart = [
            'labels' => $ticketsByType->keys()->map(fn ($id) => $ticketTypes[$id]?->name ?? 'Unknown')->values()->toArray(),
            'data' => $ticketsByType->values()->toArray(),
        ];

        $inProgress = (clone $open)->whereHas('status', fn ($q) => $q->whereIn('name', ['In Progress', 'Pending']))->count();
        $stages = [
            'Received' => $totalTickets,
            'Assigned' => $totalTickets - $unassigned,
            'In progress or pending' => $inProgress,
            'Resolved or closed' => $resolved,
        ];

        $activeFiltersCount = collect([$filterStatusId, $filterPriorityId, $filterCategoryId, $filterYear, $filterMonth])
            ->filter(fn ($v) => ! empty($v) && $v !== 'all')
            ->count();

        return view('pages.dashboard.tickets', compact(
            'totalTickets',
            'openTickets',
            'unassigned',
            'openUnassigned',
            'resolved',
            'avgResolution',
            'avgResponse',
            'myTickets',
            'myOpenTickets',
            'recentTickets',
            'chartStatusData',
            'ticketTimeframes',
            'priorityChart',
            'categoryChart',
            'stages',
            'typeChart',
            'statuses',
            'priorities',
            'categories',
            'filterStatusId',
            'filterPriorityId',
            'filterCategoryId',
            'filterYear',
            'filterMonth',
            'activeFiltersCount',
        ));
    }

    private function timeframes(Builder $tickets): array
    {
        $now = Carbon::now();
        $firstMonth = $now->copy()->startOfMonth()->subMonths(11);
        $activity = (clone $tickets)
            ->where(fn ($query) => $query->where('created_at', '>=', $firstMonth)
                ->orWhere('completed_date', '>=', $firstMonth->toDateString()))
            ->select(['created_at', 'completed_date', 'completed_time'])
            ->cursor();

        $periods = [
            '12months' => [$firstMonth, 12, 'month', 'M Y'],
            '30days' => [$now->copy()->startOfDay()->subDays(29), 30, 'day', 'd M'],
            '7days' => [$now->copy()->startOfDay()->subDays(6), 7, 'day', 'd M'],
            '24hours' => [$now->copy()->startOfHour()->subHours(23), 24, 'hour', 'H:00'],
        ];
        $buckets = [];
        foreach ($periods as $key => [$start, $length, $unit, $format]) {
            for ($i = 0; $i < $length; $i++) {
                $label = $start->copy()->addUnit($unit, $i)->format($format);
                $buckets[$key][$label] = ['created' => 0, 'completed' => 0];
            }
        }

        foreach ($activity as $ticket) {
            foreach (['created' => $ticket->created_at, 'completed' => $ticket->completed_at] as $event => $date) {
                if (! $date || $date->gt($now)) {
                    continue;
                }
                foreach ($periods as $key => [$start, , , $format]) {
                    // A completion date alone cannot identify the hour.
                    if ($date->lt($start) || ($key === '24hours' && $event === 'completed' && ! $ticket->completed_time)) {
                        continue;
                    }
                    $buckets[$key][$date->format($format)][$event]++;
                }
            }
        }

        return array_map(fn ($rows) => [
            'labels' => array_keys($rows),
            'created' => array_column($rows, 'created'),
            'completed' => array_column($rows, 'completed'),
        ], $buckets);
    }

    private function statusColor(string $color, string $name = ''): string
    {
        $color = trim(strtolower($color));
        $name = trim(strtolower($name));

        if (preg_match('/^#[0-9a-f]{6}$/', $color)) {
            return $color;
        }

        if (str_contains($name, 'new') || str_contains($name, 'open')) {
            return '#06b6d4'; // Cyan
        }
        if (str_contains($name, 'progress')) {
            return '#f97316'; // Orange
        }
        if (str_contains($name, 'pending') || str_contains($name, 'hold')) {
            return '#8b5cf6'; // Purple
        }
        if (str_contains($name, 'resolved') || str_contains($name, 'closed') || str_contains($name, 'done')) {
            return '#22c55e'; // Green
        }

        return match ($color) {
            'primary' => AppSetting::get('brand_color'),
            'success' => '#22c55e',
            'danger', 'error' => '#ef4444',
            'warning', 'orange' => '#f97316',
            'info', 'cyan' => '#06b6d4',
            'purple' => '#8b5cf6',
            default => '#64748b',
        };
    }
}
