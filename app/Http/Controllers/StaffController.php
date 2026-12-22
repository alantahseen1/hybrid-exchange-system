<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountIndexRequest;
use App\Http\Requests\StaffStoreRequest;
use App\Http\Requests\StaffUpdateRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class StaffController extends Controller
{
    public function index(AccountIndexRequest $request): View
    {
        $staff = User::query()
            ->with('role')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($request->query('status'), ['active', 'inactive'], true), function ($query) use ($request): void {
                $query->where('status', $request->query('status'));
            })
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('staff.index', compact('staff'));
    }

    public function create(): View
    {
        $roles = Role::query()->whereIn('name', ['Employee', 'Office Owner'])->orderBy('name')->get();

        return view('staff.create', compact('roles'));
    }

    public function store(StaffStoreRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return redirect()->route('staff.index')->with('success', __('Staff account created.'));
    }

    public function edit(User $staff): View
    {
        $roles = Role::query()->whereIn('name', ['Employee', 'Office Owner'])->orderBy('name')->get();

        return view('staff.edit', compact('staff', 'roles'));
    }

    public function update(StaffUpdateRequest $request, User $staff): RedirectResponse
    {
        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $staff->update($data);

        return redirect()->route('staff.index')->with('success', __('Staff account updated.'));
    }
}
