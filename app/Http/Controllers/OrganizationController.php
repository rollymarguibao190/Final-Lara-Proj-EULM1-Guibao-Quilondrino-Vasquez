<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
        public function create(Request $request): View
    {
        abort_unless($request->user()->role === 'admin', 403);

        $staff = \App\Models\User::where('role', 'staff')->whereDoesntHave('organization')->orderBy('name')->get();

        return view('organizations.create', compact('staff'));
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:organizations,name'],
            'category' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
            'organizer_id' => ['required', \Illuminate\Validation\Rule::exists('users', 'id')->where('role', 'staff'), 'unique:organizations,organizer_id'],
        ]);

        $organization = new Organization($data);
        $organization->organizer_id = $data['organizer_id'];
        $organization->save();

        return redirect()->route('organizations.index')->with('success', 'Organization added.');
    }
    public function index(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $request->input('search');

        $organizations = Organization::with('organizer')
            ->when($search !== null, fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('category', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('organizations.index', compact('organizations', 'search'));
    }
}