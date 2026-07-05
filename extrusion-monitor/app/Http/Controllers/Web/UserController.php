<?php

namespace App\Http\Controllers\Web;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::orderBy('name')->paginate(20);

        return view('user.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'operator_number'  => 'required|string|max:20|unique:users,operator_number',
            'role'             => 'required|in:admin,operator',
            'position'         => 'required|string|max:100',
            'department'       => 'nullable|string|max:100',
            'password'         => 'required|string|min:6|confirmed',
        ]);

        $validated['password'] = bcrypt($validated['password']);

        User::create($validated);

        return redirect()->back()->with('success', 'User added successfully.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'operator_number' => ['required', 'string', 'max:20', Rule::unique('users', 'operator_number')->ignore($user->id)],
            'role'            => 'required|in:admin,operator',
            'position'        => 'required|string|max:100',
            'department'      => 'nullable|string|max:100',
        ]);

        $user->update($validated);

        return redirect()->back()->with('success', 'User updated successfully.');
    }

    public function toggle(User $user): RedirectResponse
    {
        $user->is_active = !$user->is_active;
        $user->save();

        $message = $user->is_active ? 'User activated.' : 'User deactivated.';

        return redirect()->back()->with('success', $message);
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user->update(['password' => bcrypt($validated['password'])]);

        return redirect()->back()->with('success', 'Password reset successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            return redirect()->back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->back()->with('success', 'User deleted.');
    }
}
