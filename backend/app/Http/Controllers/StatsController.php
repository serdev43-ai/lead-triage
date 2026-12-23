<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class StatsController extends Controller
{
    /** The last seven calendar days in the manager's time zone, today included. */
    public function __invoke(): JsonResponse
    {
        $zone = config('leads.timezone');
        $start = now($zone)->startOfDay()->subDays(6);
        $columns = ['source', 'status', 'type', 'received_at', 'taken_at'];

        $week = Lead::where('received_at', '>=', $start->copy()->utc())->toBase()->get($columns);
        $previous = Lead::whereBetween('received_at', [$start->copy()->subDays(7)->utc(), $start->copy()->utc()])->toBase()->get($columns);

        $days = $week->groupBy(fn ($lead) => now()->parse($lead->received_at, 'UTC')->timezone($zone)->toDateString());

        return response()->json([
            'total' => $week->count(),
            'previous_total' => $previous->count(),
            'spam' => $week->where('status', LeadStatus::Spam->value)->count(),
            'reaction_minutes' => $this->reaction($week),
            'previous_reaction_minutes' => $this->reaction($previous),
            'waiting' => Lead::whereIn('status', [LeadStatus::Open, LeadStatus::NeedsReview])->count(),
            'by_type' => $week->whereNotNull('type')->countBy('type'),
            'by_source' => $week->countBy('source'),
            'per_day' => collect(range(0, 6))->map(function (int $i) use ($start, $days) {
                $date = $start->copy()->addDays($i)->toDateString();
                $leads = $days->get($date, collect());
                $spam = $leads->where('status', LeadStatus::Spam->value)->count();

                return ['date' => $date, 'leads' => $leads->count() - $spam, 'spam' => $spam];
            }),
        ]);
    }

    /** Average time from arrival to "Take", in minutes. */
    private function reaction(Collection $leads): ?float
    {
        $minutes = $leads->whereNotNull('taken_at')
            ->map(fn ($lead) => (strtotime($lead->taken_at) - strtotime($lead->received_at)) / 60);

        return $minutes->isEmpty() ? null : round($minutes->avg(), 1);
    }
}
