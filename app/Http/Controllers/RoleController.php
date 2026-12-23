<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $query = Role::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $tab = in_array($request->input('tab'), ['assigned', 'unassigned'], true) ? $request->input('tab') : null;
        $total = (clone $query)->count();
        $assigned = (clone $query)->has('users')->count();
        $summary = ['total' => $total, 'assigned' => $assigned, 'unassigned' => $total - $assigned];

        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100, 250, 500]) ? (int) $request->input('per_page') : 50;
        $sort = in_array($request->input('sort_by'), ['name', 'users_count', 'permissions_count'], true) ? $request->input('sort_by') : 'name';
        $direction = $request->input('sort_dir') === 'desc' ? 'desc' : 'asc';
        $roles = $query->with(['permissions' => fn ($q) => $q->orderBy('name')])->withCount(['users', 'permissions'])
            ->when($tab === 'assigned', fn ($q) => $q->has('users'))
            ->when($tab === 'unassigned', fn ($q) => $q->doesntHave('users'))
            ->orderBy($sort, $direction)->latest('id')->paginate($perPage)->withQueryString();

        return view('pages.roles.index', compact('roles', 'summary', 'tab'));
    }

    public function create()
    {
        $permissions = Permission::orderBy('name')->get();

        return view('pages.roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $role = Role::create(['name' => $request->name]);
        if ($request->has('permissions')) {
            $permissions = Permission::whereIn('id', $request->permissions)->get();
            $role->syncPermissions($permissions);
        }

        return redirect()->route('roles.index')->with('success', 'Role created successfully.');
    }

    public function edit(Role $role)
    {
        $permissions = Permission::orderBy('name')->get();
        $role->loadCount('users');
        $rolePermissions = $role->permissions->pluck('id')->toArray();

        return view('pages.roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,'.$role->id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $role->update(['name' => $request->name]);
        $permissions = Permission::whereIn('id', $request->permissions ?? [])->get();
        $role->syncPermissions($permissions);

        return redirect()->route('roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
    }
}
