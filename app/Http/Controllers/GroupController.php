<?php

namespace App\Http\Controllers;

use App\Models\FacebookGroup;
use App\Rules\FacebookLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(): View
    {
        return view('groups', [
            'groups' => FacebookGroup::orderByDesc('is_active')->orderBy('name')->orderBy('id')->get(),
            'editing' => null,
        ]);
    }

    public function edit(FacebookGroup $group): View
    {
        return view('groups', [
            'groups' => FacebookGroup::orderByDesc('is_active')->orderBy('name')->orderBy('id')->get(),
            'editing' => $group,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        FacebookGroup::create($this->validated($request));

        return redirect()->route('groups.index')->with('notice', 'Group added.');
    }

    public function update(Request $request, FacebookGroup $group): RedirectResponse
    {
        $group->update($this->validated($request));

        return redirect()->route('groups.index')->with('notice', 'Group updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['bail', 'required', 'url:https', 'max:2048', new FacebookLink('group')],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
