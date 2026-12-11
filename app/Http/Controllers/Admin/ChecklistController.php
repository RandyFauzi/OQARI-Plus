<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\ChecklistRun;
use App\Models\ChecklistSubmission;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use App\Services\BranchContext;
use App\Services\MediaService;
use App\Services\OutletCrewSession;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChecklistController extends Controller
{
    public function index(Request $request, BranchContext $branches): View
    {
        $user = $request->user();
        $shop = $user->shop;
        abort_unless($shop, 403);

        $isOwner = $user->role === 'owner';
        $activeBranch = $branches->branch();
        $activeCrew = $user->role === 'outlet' ? app(OutletCrewSession::class)->current($user) : null;
        $tz = config('attendance.timezone', config('app.timezone'));
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:all,done,pending'],
            'tab' => ['nullable', 'in:report,templates,tasks'],
        ]);
        $date = $validated['date'] ?? CarbonImmutable::now($tz)->toDateString();
        $statusFilter = $validated['status'] ?? 'all';
        $filterBranchId = $isOwner
            ? ($request->has('branch_id') ? (isset($validated['branch_id']) ? (int) $validated['branch_id'] : null) : $activeBranch?->id)
            : $activeBranch?->id;

        $allBranches = $isOwner && $shop->branches_enabled
            ? Branch::where('shop_id', $shop->id)->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();

        $templates = ChecklistTemplate::where('shop_id', $shop->id)
            ->with(['items', 'targetBranch:id,name'])
            ->orderByDesc('is_active')
            ->orderBy('title')
            ->get();

        if ($isOwner) {
            $runs = ChecklistRun::withoutGlobalScope('branch')
                ->where('shop_id', $shop->id)
                ->whereDate('period_date', $date)
                ->when($filterBranchId, fn ($q) => $q->where('branch_id', $filterBranchId))
                ->with(['branch:id,name', 'submissions' => fn ($q) => $q->withoutGlobalScope('branch')->with(['submitter:id,name,role', 'outletUser:id,name'])])
                ->get();

            $activeTab = $validated['tab'] ?? 'report';

            return view('Admin.Checklists.index', compact(
                'shop', 'user', 'isOwner', 'activeBranch', 'activeCrew', 'date', 'statusFilter',
                'filterBranchId', 'allBranches', 'templates', 'runs', 'activeTab', 'tz'
            ));
        }

        $effectiveRole = $activeCrew?->role ?? $user->role;
        $myTemplates = $templates->filter(
            fn (ChecklistTemplate $tpl): bool => $tpl->is_active
                && $tpl->appliesToBranch($activeBranch?->id)
                && $tpl->appliesToRole($effectiveRole)
        )->values();

        $runsByTemplate = collect();
        foreach ($myTemplates as $tpl) {
            $run = ChecklistRun::withoutGlobalScope('branch')->firstOrCreate([
                'checklist_template_id' => $tpl->id,
                'branch_id' => $activeBranch?->id,
                'period_date' => $date,
            ], [
                'shop_id' => $shop->id,
            ]);
            $run->load(['submissions' => fn ($q) => $q->withoutGlobalScope('branch')->with(['submitter:id,name,role'])]);
            $runsByTemplate->put($tpl->id, $run);
        }

        $activeTab = 'tasks';

        return view('Admin.Checklists.index', compact(
            'shop', 'user', 'isOwner', 'activeBranch', 'activeCrew', 'date', 'statusFilter',
            'filterBranchId', 'allBranches', 'myTemplates', 'runsByTemplate', 'activeTab', 'tz'
        ));
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'owner' && $user->shop_id, 403);

        $data = $this->validateTemplate($request, $user->shop_id);

        DB::transaction(function () use ($user, $data): void {
            $roles = $data['target_roles'] ?? ['all'];
            if (in_array('all', $roles, true)) {
                $roles = ['all'];
            }

            $template = ChecklistTemplate::create([
                'shop_id' => $user->shop_id,
                'target_branch_id' => $data['target_branch_id'] ?? null,
                'created_by' => $user->id,
                'title' => trim($data['title']),
                'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                'frequency' => $data['frequency'],
                'target_roles' => $roles,
                'is_active' => true,
            ]);

            $this->syncTemplateItems($template, $data['items']);
        });

        return redirect()->route('admin.checklists.index', ['tab' => 'templates'])
            ->with('success', 'Template checklist berhasil dibuat.');
    }

    public function updateTemplate(Request $request, ChecklistTemplate $template): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'owner' && (int) $template->shop_id === (int) $user->shop_id, 403);

        $data = $this->validateTemplate($request, $user->shop_id);

        DB::transaction(function () use ($template, $data): void {
            $roles = $data['target_roles'] ?? ['all'];
            if (in_array('all', $roles, true)) {
                $roles = ['all'];
            }

            $template->update([
                'target_branch_id' => $data['target_branch_id'] ?? null,
                'title' => trim($data['title']),
                'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                'frequency' => $data['frequency'],
                'target_roles' => $roles,
            ]);

            $this->syncTemplateItems($template, $data['items']);
        });

        return redirect()->route('admin.checklists.index', ['tab' => 'templates'])
            ->with('success', 'Template checklist berhasil diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validateTemplate(Request $request, int $shopId): array
    {
        $actionKeys = array_keys(ChecklistTemplateItem::actionOptions());

        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'frequency' => ['required', Rule::in(['DAILY', 'WEEKLY', 'ONCE'])],
            'target_branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('shop_id', $shopId)],
            'target_roles' => ['nullable', 'array'],
            'target_roles.*' => ['string', Rule::in(['all', ...array_keys(config('access.roles', []))])],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.title' => ['required', 'string', 'max:150'],
            'items.*.instructions' => ['nullable', 'string', 'max:400'],
            'items.*.require_photo' => ['nullable', 'boolean'],
            'items.*.action_route' => ['nullable', 'string', Rule::in($actionKeys)],
        ]);
    }

    /** @param array<int, array<string, mixed>> $items */
    private function syncTemplateItems(ChecklistTemplate $template, array $items): void
    {
        $actionOptions = ChecklistTemplateItem::actionOptions();
        $keptIds = [];

        foreach (array_values($items) as $idx => $item) {
            $actionKey = ! empty($item['action_route']) && isset($actionOptions[$item['action_route']])
                ? (string) $item['action_route']
                : null;
            $payload = [
                'title' => trim((string) $item['title']),
                'instructions' => isset($item['instructions']) && trim((string) $item['instructions']) !== '' ? trim((string) $item['instructions']) : null,
                'require_photo' => array_key_exists('require_photo', $item) ? (bool) $item['require_photo'] : true,
                'action_route' => $actionKey,
                'action_label' => $actionKey ? $actionOptions[$actionKey]['label'] : null,
                'sort_order' => $idx + 1,
            ];

            $existing = ! empty($item['id'])
                ? $template->items()->whereKey((int) $item['id'])->first()
                : null;

            if ($existing) {
                $existing->update($payload);
                $keptIds[] = $existing->id;
            } else {
                $created = $template->items()->create($payload);
                $keptIds[] = $created->id;
            }
        }

        if ($keptIds !== []) {
            $template->items()->whereNotIn('id', $keptIds)->delete();
        }
    }

    public function toggleTemplate(Request $request, ChecklistTemplate $template): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'owner' && (int) $template->shop_id === (int) $user->shop_id, 403);

        $template->update(['is_active' => ! $template->is_active]);

        return redirect()->route('admin.checklists.index', ['tab' => 'templates'])
            ->with('success', $template->is_active ? 'Checklist diaktifkan.' : 'Checklist dinonaktifkan.');
    }

    public function destroyTemplate(Request $request, ChecklistTemplate $template): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'owner' && (int) $template->shop_id === (int) $user->shop_id, 403);

        $template->delete();

        return redirect()->route('admin.checklists.index', ['tab' => 'templates'])
            ->with('success', 'Checklist berhasil dihapus.');
    }

    public function submitItem(Request $request, ChecklistTemplateItem $item, BranchContext $branches, MediaService $media): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $template = $item->template()->where('shop_id', $user->shop_id)->first();
        abort_unless($template && $template->is_active, 404);

        $activeBranch = $branches->branch();
        abort_unless($template->appliesToBranch($activeBranch?->id), 403);

        $actor = $user->role === 'outlet' ? app(OutletCrewSession::class)->current($user) : $user;
        if ($user->role === 'outlet' && ! $actor) {
            throw ValidationException::withMessages([
                'crew' => 'Masuk sebagai Crew terlebih dahulu di Dashboard Outlet untuk mengerjakan checklist.',
            ]);
        }

        $tz = config('attendance.timezone', config('app.timezone'));
        $today = CarbonImmutable::now($tz)->toDateString();

        $run = ChecklistRun::withoutGlobalScope('branch')->firstOrCreate([
            'checklist_template_id' => $template->id,
            'branch_id' => $activeBranch?->id,
            'period_date' => $today,
        ], [
            'shop_id' => $user->shop_id,
        ]);

        $existing = ChecklistSubmission::withoutGlobalScope('branch')
            ->where('checklist_run_id', $run->id)
            ->where('checklist_template_item_id', $item->id)
            ->first();

        $data = $request->validate([
            'photo' => [
                $item->require_photo && ! $existing?->evidence_photo_path ? 'required' : 'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'photo.required' => 'Foto evidence wajib dilampirkan untuk tugas ini.',
        ]);

        $photoPath = $existing?->evidence_photo_path;
        if ($request->hasFile('photo')) {
            $newPath = $media->storeChecklistEvidence($request->file('photo'), (int) $user->shop_id, $today);
            if ($photoPath) {
                $media->delete($photoPath);
            }
            $photoPath = $newPath;
        }

        $submission = ChecklistSubmission::withoutGlobalScope('branch')->updateOrCreate([
            'checklist_run_id' => $run->id,
            'checklist_template_item_id' => $item->id,
        ], [
            'shop_id' => $user->shop_id,
            'branch_id' => $activeBranch?->id,
            'submitted_by_user_id' => $actor->id,
            'outlet_user_id' => $user->role === 'outlet' ? $user->id : null,
            'evidence_photo_path' => $photoPath,
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            'submitted_at' => now(),
        ]);

        if (class_exists(ActivityLog::class)) {
            ActivityLog::create([
                'shop_id' => $user->shop_id,
                'user_id' => $actor->id,
                'action' => 'checklist.item_submitted',
                'entity_type' => ChecklistSubmission::class,
                'entity_id' => $submission->id,
                'description' => ($actor->name ?? 'Crew').' menyelesaikan checklist "'.$item->title.'"'.($activeBranch ? ' di '.$activeBranch->name : ''),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'submission' => [
                    'id' => $submission->id,
                    'evidence_url' => $submission->evidenceUrl(),
                    'submitted_at' => $submission->submitted_at?->timezone($tz)->format('d M Y, H:i'),
                    'submitter_name' => $actor->name,
                ],
            ]);
        }

        return back()->with('success', 'Tugas "'.$item->title.'" selesai dan evidence tersimpan.');
    }

    public function itemHistory(Request $request, ChecklistTemplateItem $item): JsonResponse
    {
        $user = $request->user();
        $template = $item->template()->where('shop_id', $user->shop_id)->first();
        abort_unless($user->role === 'owner' && $template, 403);

        $tz = config('attendance.timezone', config('app.timezone'));
        $submissions = ChecklistSubmission::withoutGlobalScope('branch')
            ->where('shop_id', $user->shop_id)
            ->where('checklist_template_item_id', $item->id)
            ->with(['run.branch:id,name', 'submitter:id,name,role'])
            ->orderByDesc('submitted_at')
            ->limit(60)
            ->get()
            ->map(fn (ChecklistSubmission $sub): array => [
                'id' => $sub->id,
                'period_date' => $sub->run?->period_date ? CarbonImmutable::parse($sub->run->period_date)->format('d M Y') : '-',
                'branch_name' => $sub->run?->branch?->name ?? 'Pusat / Utama',
                'crew_name' => $sub->submitter?->name ?? 'Staf',
                'crew_role' => $sub->submitter?->role ? (config('access.roles.'.$sub->submitter->role) ?? $sub->submitter->role) : '-',
                'submitted_at' => $sub->submitted_at?->timezone($tz)->format('d M Y, H:i') ?? '-',
                'notes' => $sub->notes,
                'evidence_url' => $sub->evidenceUrl(),
            ])
            ->values();

        return response()->json([
            'item' => [
                'id' => $item->id,
                'title' => $item->title,
                'template_title' => $template->title,
            ],
            'history' => $submissions,
        ]);
    }
}
