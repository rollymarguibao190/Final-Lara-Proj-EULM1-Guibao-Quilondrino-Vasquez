<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $request->input('search');

        $users = User::when($search !== null, fn ($query) => $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
        }))->orderBy('name')->paginate(10)->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('users.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = new User($data);
        $user->role = $data['role'];
        $user->save();

        return redirect()->route('users.index')->with('success', 'User added.');
    }

    public function edit(User $user): View
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if ($user->is($request->user()) && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }
        if ($user->organization()->exists() && $data['role'] !== 'staff') {
            return back()->withErrors(['role' => 'Assign another organizer to their organization first.']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->fill($data);
        $user->role = $data['role'];
        $user->save();

        return redirect()->route('users.index')->with('success', 'User saved.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }
        if ($user->organization()->exists() || $user->registrations()->exists()
            || Event::where('reviewed_by', $user->id)->exists()) {
            return back()->withErrors(['user' => 'This user has an organization, registrations or reviews, so they cannot be deleted.']);
        }

        $user->delete();

        return back()->with('success', 'User deleted.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:254', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', 'in:admin,staff,student'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ]);
    }
}