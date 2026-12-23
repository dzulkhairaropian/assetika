<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Department;
use App\Models\Location;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100, 250, 500]) ? (int) $request->input('per_page') : 50;
        $sortBy = in_array($request->input('sort_by'), ['name', 'email', 'is_active', 'created_at']) ? $request->input('sort_by') : 'created_at';
        $sortDir = strtolower($request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        $tab = $request->input('tab');
        if (! in_array($tab, ['active', 'inactive', 'today'], true)) {
            $tab = $request->filled('is_active') ? ($request->boolean('is_active') ? 'active' : 'inactive') : null;
        }

        $query = User::filter($request->except('is_active'));
        $today = Carbon::today();
        $summary = [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->where('is_active', true)->count(),
            'inactive' => (clone $query)->where('is_active', false)->count(),
            'today' => (clone $query)->whereDate('created_at', $today)->count(),
        ];
        $users = $query->with(['roles', 'department', 'company', 'position', 'location'])
            ->when(in_array($tab, ['active', 'inactive'], true), fn ($q) => $q->where('is_active', $tab === 'active'))
            ->when($tab === 'today', fn ($q) => $q->whereDate('created_at', $today))
            ->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->paginate($perPage)->withQueryString();

        return view('pages.users.index', compact('users', 'summary', 'tab') + $this->options());
    }

    public function show(User $user)
    {
        return redirect()->route('users.edit', $user);
    }

    private function options(): array
    {
        return [
            'roles' => Role::orderBy('name')->get(),
            'companies' => Company::orderBy('name')->get(),
            'departments' => Department::with('company:id,name')->orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
        ];
    }

    public function create()
    {
        return view('pages.users.create', $this->options());
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:50',
            'roles' => 'required|array',
            'roles.*' => 'integer|exists:roles,id',
            'company_id' => 'nullable|exists:companies,id',
            'department_id' => 'nullable|exists:departments,id',
            'location_id' => 'nullable|exists:locations,id',
            'position_id' => 'nullable|exists:positions,id',
            'is_active' => 'nullable|boolean',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'company_id' => $request->company_id,
            'department_id' => $request->department_id,
            'location_id' => $request->location_id,
            'position_id' => $request->position_id,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : true,
        ]);

        $roles = collect($request->roles)->map(fn ($val) => is_numeric($val) ? (int) $val : $val)->toArray();
        $user->assignRole($roles);

        if ($request->has('create_another')) {
            return redirect()->route('users.create')->with('success', 'User created successfully.');
        }

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        $userRoles = $user->roles->pluck('id')->all();

        return view('pages.users.edit', compact('user', 'userRoles') + $this->options());
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'phone' => 'nullable|string|max:50',
            'roles' => 'required|array',
            'roles.*' => 'integer|exists:roles,id',
            'company_id' => 'nullable|exists:companies,id',
            'department_id' => 'nullable|exists:departments,id',
            'location_id' => 'nullable|exists:locations,id',
            'position_id' => 'nullable|exists:positions,id',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'company_id' => $request->company_id,
            'department_id' => $request->department_id,
            'location_id' => $request->location_id,
            'position_id' => $request->position_id,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : false,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);
        $roles = collect($request->roles)->map(fn ($val) => is_numeric($val) ? (int) $val : $val)->toArray();
        $user->syncRoles($roles);

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:users,id',
        ]);

        $ids = array_diff($request->ids, [auth()->id()]);

        if (! empty($ids)) {
            User::whereIn('id', $ids)->delete();
        }

        return redirect()->route('users.index')->with('success', 'Selected users deleted successfully.');
    }

    public function bulkStatus(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:users,id',
            'is_active' => 'required|boolean',
        ]);

        $status = (bool) $request->is_active;

        User::whereIn('id', $request->ids)->update(['is_active' => $status]);

        $statusText = $status ? 'activated' : 'deactivated';

        return redirect()->route('users.index')->with('success', "Selected users {$statusText} successfully.");
    }
}
