<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $request->input('search');

        $organizations = Organization::with('organizer')
            ->when($search !== null, fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('category', 'like', "%{$search}%");
            }))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('organizations.index', compact('organizations', 'search'));
    }

    public function show(Request $request, Organization $organization): View
    {
        // Same visibility rule as the Events pages, so pending events don't leak
        $events = $organization->events()->visibleTo($request->user())->orderBy('start_at')->get();

        return view('organizations.show', compact('organization', 'events'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->role === 'admin', 403);
        $staff = $this->availableStaff();

        return view('organizations.create', compact('staff'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $this->validated($request);

        $organization = new Organization($data);
        $organization->organizer_id = $data['organizer_id'];
        $organization->save();

        return redirect()->route('organizations.index')->with('success', 'Organization added.');
    }

    public function edit(Request $request, Organization $organization): View
    {
        $this->authorizeEdit($request, $organization);
        $staff = $this->availableStaff($organization);

        return view('organizations.create', compact('organization', 'staff'));
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        $this->authorizeEdit($request, $organization);
        $data = $this->validated($request, $organization);

        $organization->fill($data);
        if (isset($data['organizer_id'])) {
            $organization->organizer_id = $data['organizer_id'];
        }
        $organization->save();

        return redirect()->route('organizations.show', $organization)->with('success', 'Organization saved.');
    }
        public function destroy(Organization $organization): RedirectResponse
    {
        $deleted = \Illuminate\Support\Facades\DB::transaction(function () use ($organization) {
            // Same lock as event creation, so no event can slip in while deleting
            $locked = Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            return $locked->events()->exists() ? false : $locked->delete();
        });

        if (! $deleted) {
            return back()->withErrors(['delete' => 'This organization has events, so it cannot be deleted.']);
        }

        return redirect()->route('organizations.index')->with('success', 'Organization deleted.');
    }

    private function authorizeEdit(Request $request, Organization $organization): void
    {
        $user = $request->user();
        abort_unless($user->role === 'admin'
            || ($user->role === 'staff' && $organization->organizer_id == $user->id), 403);
    }

    private function availableStaff(?Organization $organization = null)
    {
        return User::where('role', 'staff')->where(function ($query) use ($organization) {
            $query->whereDoesntHave('organization');
            if ($organization) {
                $query->orWhere('id', $organization->organizer_id);
            }
        })->orderBy('name')->get();
    }

    private function validated(Request $request, ?Organization $organization = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150', Rule::unique('organizations')->ignore($organization?->id)],
            'category' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
            'facebook_url' => ['nullable', 'url:http,https', 'max:500'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:500'],
        ];

        // Only admin can set the organizer; anyone else's value is ignored
        if ($request->user()->role === 'admin') {
            $rules['organizer_id'] = ['required', Rule::exists('users', 'id')->where('role', 'staff'),
                Rule::unique('organizations', 'organizer_id')->ignore($organization?->id)];
        }

        return $request->validate($rules);
    }
}