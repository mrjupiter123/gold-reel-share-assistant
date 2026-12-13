<?php

namespace App\Http\Controllers;

use App\Models\FacebookGroup;
use App\Rules\FacebookLink;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
        $this->save($request, new FacebookGroup);

        return redirect()->route('groups.index')->with('notice', 'Group added.');
    }

    public function update(Request $request, FacebookGroup $group): RedirectResponse
    {
        $this->save($request, $group);

        return redirect()->route('groups.index')->with('notice', 'Group updated.');
    }

    private function save(Request $request, FacebookGroup $group): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['bail', 'required', 'url:https', 'max:2048', new FacebookLink('group')],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['url_key'] = FacebookLink::groupKey($data['url']);

        try {
            $group->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['url' => 'This Facebook group is already saved.']);
        }
    }
}
