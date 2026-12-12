<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RetentionController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'onboarding');
        if (! in_array($tab, ['onboarding', 'trial_expiring', 'dormant'], true)) {
            $tab = 'onboarding';
        }

        $search = trim((string) $request->query('search', ''));
        $dormantCutoff = now()->subDays(14);
        $trialCutoff = now()->addDays(7);

        $onboardingQuery = fn (): Builder => Shop::query()
            ->where(function (Builder $query): void {
                $query->whereNull('onboarding_status')
                    ->orWhere('onboarding_status', '!=', 'completed');
            });

        $trialQuery = fn (): Builder => Shop::query()
            ->where('status', 'trial')
            ->where(function (Builder $query) use ($trialCutoff): void {
                $query->whereNull('trial_ends_at')
                    ->orWhere('trial_ends_at', '<=', $trialCutoff);
            });

        $dormantQuery = fn (): Builder => Shop::query()
            ->where('status', 'active')
            ->whereDoesntHave('orders', fn (Builder $q) => $q->where('created_at', '>', $dormantCutoff))
            ->where(function (Builder $query) use ($dormantCutoff): void {
                $query->where('last_active_at', '<=', $dormantCutoff)
                    ->orWhere(function (Builder $sub) use ($dormantCutoff): void {
                        $sub->whereNull('last_active_at')
                            ->where(function (Builder $inner) use ($dormantCutoff): void {
                                $inner->whereHas('orders')
                                    ->orWhere('created_at', '<=', $dormantCutoff);
                            });
                    });
            });

        $counts = [
            'onboarding' => $onboardingQuery()->count(),
            'trial_expiring' => $trialQuery()->count(),
            'dormant' => $dormantQuery()->count(),
        ];

        $activeQuery = match ($tab) {
            'trial_expiring' => $trialQuery(),
            'dormant' => $dormantQuery(),
            default => $onboardingQuery(),
        };

        $shops = $activeQuery
            ->withCount(['users', 'orders'])
            ->withMax('orders', 'created_at')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('whatsapp_number', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('SuperAdmin.retention.index', compact('shops', 'tab', 'counts', 'search'));
    }
}
