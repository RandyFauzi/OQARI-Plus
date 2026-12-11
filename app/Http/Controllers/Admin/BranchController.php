<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Branch\ManageBranches;
use App\Actions\Branch\ManageStaticQris;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\BranchContext;
use App\Services\MediaService;
use App\Services\SchemaCompatibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request, BranchContext $context, MediaService $media, SchemaCompatibility $schema): View
    {
        $user = $request->user();
        abort_unless($user->shop_id, 404);
        $context->clear();

        $branches = $context->accessible($user)->withCount('memberships')->orderByDesc('is_primary')->orderBy('name')->get();

        $staticQrisReady = $user->role === 'owner' && $schema->missing(['static_qris']) === [];
        $staticQrisUrls = $staticQrisReady
            ? $branches->mapWithKeys(fn (Branch $branch): array => [$branch->id => $media->url($branch->static_qris_path)])
            : [];
        $outletAccounts = $user->role === 'owner'
            ? User::where('shop_id', $user->shop_id)->where('role', 'outlet')->get()->keyBy('outlet_branch_id')
            : collect();

        return view('Admin.Branches.index', compact('branches', 'staticQrisUrls', 'staticQrisReady', 'outletAccounts'));
    }

    public function updateStaticQris(Request $request, int $branch, ManageStaticQris $action): RedirectResponse
    {
        $outlet = $this->activeOwnedBranch($request, $branch);
        $data = $request->validateWithBag('qris'.$branch, [
            'static_qris' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:3072', 'dimensions:min_width=200,min_height=200,max_width=2400,max_height=2400'],
        ], ['static_qris.dimensions' => 'Gunakan gambar QRIS berukuran 200 sampai 2400 piksel pada tiap sisi.']);
        $action->execute($outlet, $data['static_qris']);

        return back()->with('success', 'QRIS statis outlet disimpan.');
    }

    public function removeStaticQris(Request $request, int $branch, ManageStaticQris $action): RedirectResponse
    {
        $action->execute($this->activeOwnedBranch($request, $branch), null);

        return back()->with('success', 'QRIS statis outlet dinonaktifkan.');
    }

    private function activeOwnedBranch(Request $request, int $branch): Branch
    {
        return Branch::where('shop_id', $this->owner($request)->shop_id)->where('is_active', true)->findOrFail($branch);
    }

    public function store(Request $request, ManageBranches $branches): RedirectResponse
    {
        $shop = $this->owner($request)->shop;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'attendance_radius_meters' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'outlet_email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'outlet_password' => ['nullable', 'required_with:outlet_email', 'string', 'min:8', 'max:72'],
        ], [
            'latitude.required_with' => 'Latitude wajib diisi jika longitude diisi.',
            'latitude.between' => 'Koordinat latitude tidak valid (-90 s/d 90).',
            'longitude.required_with' => 'Longitude wajib diisi jika latitude diisi.',
            'longitude.between' => 'Koordinat longitude tidak valid (-180 s/d 180).',
            'attendance_radius_meters.min' => 'Radius absensi minimal 10 meter.',
            'attendance_radius_meters.max' => 'Radius absensi maksimal 5000 meter.',
            'outlet_email.unique' => 'Email akun outlet sudah digunakan. Gunakan email lain.',
            'outlet_password.required_with' => 'Password outlet wajib diisi jika email login outlet diisi.',
            'outlet_password.min' => 'Password outlet minimal 8 karakter.',
        ]);

        DB::transaction(function () use ($shop, $branches, $data): void {
            $branch = $branches->create(
                shop: $shop,
                name: $data['name'],
                address: $data['address'] ?? null,
                latitude: isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : null,
                longitude: isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : null,
                attendanceRadiusMeters: isset($data['attendance_radius_meters']) && $data['attendance_radius_meters'] !== '' ? (int) $data['attendance_radius_meters'] : null,
            );

            if (! empty($data['outlet_email'])) {
                $account = new User([
                    'shop_id' => $shop->id,
                    'role' => 'outlet',
                    'name' => $branch->name,
                    'email' => trim((string) $data['outlet_email']),
                ]);
                $account->forceFill([
                    'outlet_branch_id' => $branch->id,
                    'password' => $data['outlet_password'],
                    'is_active' => true,
                    'outlet_password_pending' => false,
                ]);
                $account->save();
            }
        });

        return redirect()->route('admin.branches.index')->with('success', 'Cabang ditambahkan.');
    }

    public function update(Request $request, int $branch): RedirectResponse
    {
        $owner = $this->owner($request);
        $branchModel = $this->activeOwnedBranch($request, $branch);
        $existingAccount = User::where('shop_id', $owner->shop_id)
            ->where('role', 'outlet')
            ->where('outlet_branch_id', $branchModel->id)
            ->first();

        $emailRule = Rule::unique('users', 'email');
        if ($existingAccount) {
            $emailRule->ignore($existingAccount->id);
        }

        $needsPassword = ! $existingAccount || ! $existingAccount->password;
        $data = $request->validate([
            'edit_branch_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'attendance_radius_meters' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'outlet_email' => ['nullable', 'email', 'max:255', $emailRule],
            'outlet_password' => [$needsPassword ? 'required_with:outlet_email' : 'nullable', 'nullable', 'string', 'min:8', 'max:72'],
        ], [
            'latitude.required_with' => 'Latitude wajib diisi jika longitude diisi.',
            'latitude.between' => 'Koordinat latitude tidak valid (-90 s/d 90).',
            'longitude.required_with' => 'Longitude wajib diisi jika latitude diisi.',
            'longitude.between' => 'Koordinat longitude tidak valid (-180 s/d 180).',
            'attendance_radius_meters.min' => 'Radius absensi minimal 10 meter.',
            'attendance_radius_meters.max' => 'Radius absensi maksimal 5000 meter.',
            'outlet_email.unique' => 'Email akun outlet sudah digunakan. Gunakan email lain.',
            'outlet_password.required_with' => 'Password outlet wajib diisi saat pertama kali membuat akun email outlet.',
            'outlet_password.min' => 'Password outlet minimal 8 karakter.',
        ]);

        DB::transaction(function () use ($owner, $branchModel, $data): void {
            $lockedBranch = Branch::where('shop_id', $owner->shop_id)->lockForUpdate()->findOrFail($branchModel->id);
            $lockedBranch->update([
                'name' => trim((string) $data['name']),
                'address' => isset($data['address']) && trim((string) $data['address']) !== '' ? trim((string) $data['address']) : null,
                'latitude' => isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : null,
                'longitude' => isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : null,
                'attendance_radius_meters' => isset($data['attendance_radius_meters']) && $data['attendance_radius_meters'] !== '' ? (int) $data['attendance_radius_meters'] : null,
            ]);

            InventoryLocation::where('shop_id', $owner->shop_id)
                ->where('branch_id', $lockedBranch->id)
                ->update(['name' => $lockedBranch->name]);

            if (! empty($data['outlet_email'])) {
                $account = User::where('shop_id', $owner->shop_id)
                    ->where('outlet_branch_id', $lockedBranch->id)
                    ->lockForUpdate()
                    ->first()
                    ?? new User(['shop_id' => $owner->shop_id, 'role' => 'outlet']);

                $account->forceFill([
                    'name' => $lockedBranch->name,
                    'email' => trim((string) $data['outlet_email']),
                    'outlet_branch_id' => $lockedBranch->id,
                    'is_active' => true,
                ]);
                if (! empty($data['outlet_password'])) {
                    $account->password = $data['outlet_password'];
                    $account->outlet_password_pending = false;
                }
                if ($account->isDirty(['email', 'password'])) {
                    $account->account_version = (int) $account->account_version + 1;
                    $account->remember_token = null;
                }
                $account->save();
            } elseif ($existing = User::where('shop_id', $owner->shop_id)->where('outlet_branch_id', $lockedBranch->id)->lockForUpdate()->first()) {
                $existing->forceFill(['name' => $lockedBranch->name])->save();
            }
        });

        return redirect()->route('admin.branches.index')->with('success', 'Data cabang dan akun outlet diperbarui.');
    }

    public function staff(Request $request, int $branch): View
    {
        $owner = $this->owner($request);
        $branch = Branch::where('shop_id', $owner->shop_id)->findOrFail($branch);
        $members = $branch->memberships()->with('user')->get()->filter(fn ($member) => $member->user?->isAccountActive());
        $users = User::where('shop_id', $owner->shop_id)->unarchived()->where('is_active', true)
            ->whereNotIn('role', ['owner', 'superadmin', 'outlet'])->orderBy('name')->get();

        return view('Admin.Branches.staff', compact('branch', 'members', 'users'));
    }

    public function assign(Request $request, int $branch, ManageBranches $branches): RedirectResponse
    {
        $owner = $this->owner($request);
        $branch = Branch::where('shop_id', $owner->shop_id)->where('is_active', true)->findOrFail($branch);
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'role' => ['required', Rule::in(array_keys(config('access.roles')))],
        ]);
        $user = User::where('shop_id', $owner->shop_id)->unarchived()->findOrFail($data['user_id']);
        $branches->assign($branch, $user, $data['role']);

        return back()->with('success', 'Penugasan disimpan.');
    }

    public function unassign(Request $request, int $branch, int $user): RedirectResponse
    {
        $owner = $this->owner($request);
        $branch = Branch::where('shop_id', $owner->shop_id)->findOrFail($branch);
        $branch->memberships()->where('user_id', $user)->delete();

        return back()->with('success', 'Akses pengguna ke cabang dicabut.');
    }

    private function owner(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->role === 'owner' && $user->shop_id, 403);

        return $user;
    }
}
