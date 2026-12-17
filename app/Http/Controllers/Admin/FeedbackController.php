<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopFeedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->shop_id && $user->can('manage-settings'), 403);

        $status = (string) $request->input('status', 'all');
        $search = trim((string) $request->input('q', ''));

        $baseQuery = ShopFeedback::where('shop_id', $user->shop_id);

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'unread' => (clone $baseQuery)->where('status', ShopFeedback::STATUS_UNREAD)->count(),
            'read' => (clone $baseQuery)->where('status', ShopFeedback::STATUS_READ)->count(),
        ];

        $feedbacks = (clone $baseQuery)
            ->with('branch:id,name')
            ->when(in_array($status, [ShopFeedback::STATUS_UNREAD, ShopFeedback::STATUS_READ], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('sender_name', 'like', "%{$search}%")
                        ->orWhere('sender_phone', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN status = 'unread' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('Admin.Feedbacks.index', compact('feedbacks', 'summary', 'status', 'search'));
    }

    public function markRead(Request $request, int $feedback): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->shop_id && $user->can('manage-settings'), 403);

        $record = ShopFeedback::where('shop_id', $user->shop_id)->findOrFail($feedback);
        if ($record->isUnread()) {
            $record->update([
                'status' => ShopFeedback::STATUS_READ,
                'read_at' => now(),
            ]);
        }

        return back()->with('success', 'Kritik & saran ditandai sudah dibaca.');
    }

    public function destroy(Request $request, int $feedback): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->shop_id && $user->can('manage-settings'), 403);

        $record = ShopFeedback::where('shop_id', $user->shop_id)->findOrFail($feedback);
        $record->delete();

        return back()->with('success', 'Kritik & saran dihapus.');
    }
}
