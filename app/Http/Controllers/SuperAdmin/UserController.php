<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\SuperAdminAuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * @var array<string, list<string>>
     */
    private const CATEGORY_ROLES = [
        'superadmin' => ['superadmin'],
        'owner' => ['owner'],
        'outlet' => ['outlet'],
        'backoffice' => ['warehouse', 'central_kitchen', 'manager', 'admin'],
        'crew' => ['cashier', 'barista', 'kitchen', 'crew'],
    ];

    /**
     * @var list<string>
     */
    private const ALLOWED_ROLES = [
        'superadmin',
        'owner',
        'manager',
        'warehouse',
        'central_kitchen',
        'admin',
        'outlet',
        'cashier',
        'barista',
        'kitchen',
        'crew',
    ];

    public function index(Request $request): View
    {
        $category = (string) $request->query('category', 'all');
        if ($category !== 'all' && ! array_key_exists($category, self::CATEGORY_ROLES)) {
            $category = 'all';
        }

        $roleFilter = (string) $request->query('role', '');
        if ($roleFilter !== '' && ! in_array($roleFilter, self::ALLOWED_ROLES, true)) {
            $roleFilter = '';
        }

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $counts = [
            'all' => (int) $roleCounts->sum(),
            'superadmin' => (int) $roleCounts->only(self::CATEGORY_ROLES['superadmin'])->sum(),
            'owner' => (int) $roleCounts->only(self::CATEGORY_ROLES['owner'])->sum(),
            'outlet' => (int) $roleCounts->only(self::CATEGORY_ROLES['outlet'])->sum(),
            'backoffice' => (int) $roleCounts->only(self::CATEGORY_ROLES['backoffice'])->sum(),
            'crew' => (int) $roleCounts->only(self::CATEGORY_ROLES['crew'])->sum(),
        ];

        $users = User::with('shop')
            ->when($category !== 'all', function ($query) use ($category): void {
                $query->whereIn('role', self::CATEGORY_ROLES[$category]);
            })
            ->when($roleFilter !== '', function ($query) use ($roleFilter): void {
                $query->where('role', $roleFilter);
            })
            ->when($request->query('user_search'), function ($query, string $term): void {
                $query->where(function ($subQuery) use ($term): void {
                    $subQuery->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('staff_code', 'like', "%{$term}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('SuperAdmin.users.index', compact('users', 'category', 'roleFilter', 'counts'));
    }

    public function create(): View
    {
        $shops = Shop::orderBy('name')->get();

        return view('SuperAdmin.users.create', compact('shops'));
    }

    public function store(Request $request): RedirectResponse
    {
        $isStaffIdRole = User::usesStaffIdAuth((string) $request->input('role', ''));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                Rule::requiredIf(! $isStaffIdRole),
                'nullable',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(self::ALLOWED_ROLES)],
            'shop_id' => ['nullable', 'exists:shops,id'],
        ]);

        if ($validated['role'] === 'superadmin') {
            $validated['shop_id'] = null;
        }

        $validated['password'] = Hash::make($validated['password']);

        $created = User::create($validated);

        SuperAdminAuditLog::record(
            action: 'user.created',
            targetType: 'User',
            targetId: $created->id,
            targetLabel: "{$created->name} (".($created->email ?: $created->staff_code ?: $created->role).')',
            meta: ['role' => $created->role, 'shop_id' => $created->shop_id],
        );

        return redirect()
            ->route('superadmin.users.index', $created->role === 'superadmin' ? ['category' => 'superadmin'] : [])
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $shops = Shop::orderBy('name')->get();

        return view('SuperAdmin.users.edit', compact('user', 'shops'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $isStaffIdRole = User::usesStaffIdAuth((string) $request->input('role', ''));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                Rule::requiredIf(! $isStaffIdRole),
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(self::ALLOWED_ROLES)],
            'shop_id' => ['nullable', 'exists:shops,id'],
        ]);

        if ($validated['role'] === 'superadmin') {
            $validated['shop_id'] = null;
        }

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        SuperAdminAuditLog::record(
            action: 'user.updated',
            targetType: 'User',
            targetId: $user->id,
            targetLabel: "{$user->name} (".($user->email ?: $user->staff_code ?: $user->role).')',
            meta: ['role' => $user->role, 'shop_id' => $user->shop_id],
        );

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))->with('success', 'Pengguna berhasil diperbarui.');
        }

        return redirect()->route('superadmin.users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user() && $user->id === $request->user()->id) {
            return back()->with('error', 'Tidak bisa menghapus akun yang sedang Anda gunakan.');
        }

        if ($user->role === 'superadmin' && User::where('role', 'superadmin')->count() <= 1) {
            return back()->with('error', 'Tidak bisa menghapus satu-satunya super admin.');
        }

        SuperAdminAuditLog::record(
            action: 'user.deleted',
            targetType: 'User',
            targetId: $user->id,
            targetLabel: "{$user->name} (".($user->email ?: $user->staff_code ?: $user->role).')',
            meta: ['role' => $user->role, 'shop_id' => $user->shop_id],
        );

        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
