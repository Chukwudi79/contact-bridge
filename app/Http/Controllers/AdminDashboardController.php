<?php

namespace App\Http\Controllers;

use App\Models\ContactSource;
use App\Models\ContactSubmission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = request()->user();
        $submissions = ContactSubmission::query();
        $sources = ContactSource::query();
        if (! $user->isPlatformAdmin()) {
            $submissions->where('tenant_id', $user->tenant_id);
            $sources->where('tenant_id', $user->tenant_id);
        }

        $statuses = ['pending', 'sent', 'failed', 'in_progress', 'resolved'];
        $statusCounts = (clone $submissions)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $dailyCounts = (clone $submissions)
            ->whereBetween('created_at', [now()->subDays(6)->startOfDay(), now()->endOfDay()])
            ->get()
            ->groupBy(fn (ContactSubmission $submission) => $submission->created_at->toDateString())
            ->map(fn ($submissions) => $submissions->count());

        $trend = collect(range(6, 0))->map(function (int $daysAgo) use ($dailyCounts): array {
            $date = Carbon::today()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'total' => $dailyCounts->get($date->toDateString(), 0),
            ];
        })->all();

        $totalSubmissions = (clone $submissions)->count();
        $sentSubmissions = (int) ($statusCounts['sent'] ?? 0);
        $failedSubmissions = (int) ($statusCounts['failed'] ?? 0);
        $activeSources = (clone $sources)->where('is_active', true)->count();
        $statusCounts = collect($statuses)->mapWithKeys(fn (string $status) => [$status => (int) ($statusCounts[$status] ?? 0)]);
        $topOrigins = (clone $submissions)
                ->selectRaw('website_origin, count(*) as total')
                ->groupBy('website_origin')
                ->orderByDesc('total')
                ->limit(5)
                ->get();
        $recentSubmissions = (clone $submissions)->latest()->limit(5)->get();

        $dashboard = compact(
            'totalSubmissions',
            'sentSubmissions',
            'failedSubmissions',
            'activeSources',
            'statusCounts',
            'trend',
            'topOrigins',
            'recentSubmissions',
        );

        return view('admin.dashboard', ['dashboard' => $dashboard]);
    }
}
