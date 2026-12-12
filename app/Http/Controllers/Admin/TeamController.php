<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(): View
    {
        return view('admin.governance.team', ['users' => User::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'editor'])],
        ]);
        $temporaryPassword = Str::password(18);
        User::create([...$data, 'password' => $temporaryPassword, 'is_active' => true]);

        return back()->with('success', 'Team member created. Copy the temporary credentials now.')
            ->with('team_credentials', ['email' => $data['email'], 'password' => $temporaryPassword]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in(['admin', 'editor'])],
        ]);
        if ($user->is(auth()->user()) && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => 'You cannot remove your own administrator access.']);
        }
        $user->update($data);

        return back()->with('success', 'Team member updated.');
    }

    public function toggle(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->withErrors(['team' => 'You cannot deactivate your own account.']);
        }
        if ($user->isAdmin() && $user->is_active && User::where('role', 'admin')->where('is_active', true)->count() <= 1) {
            return back()->withErrors(['team' => 'At least one active administrator is required.']);
        }
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Team member '.($user->is_active ? 'activated.' : 'deactivated.'));
    }
}
