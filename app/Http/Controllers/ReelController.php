<?php

namespace App\Http\Controllers;

use App\Enums\ShareStatus;
use App\Models\FacebookGroup;
use App\Models\Reel;
use App\Models\ReelShare;
use App\Rules\FacebookLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReelController extends Controller
{
    public function create(): View
    {
        return view('dashboard', [
            'groups' => FacebookGroup::orderByDesc('is_active')->orderBy('name')->orderBy('id')->get(),
            'recent' => Reel::latest('id')->withCount([
                'shares', 'shares as shared_count' => fn ($query) => $query->where('status', ShareStatus::Shared->value),
            ])->limit(5)->get(),
        ]);
    }

    public function index(): View
    {
        return view('history', [
            'reels' => Reel::latest('id')->with('shares.group')->paginate(10),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'url' => ['bail', 'required', 'url:https', 'max:2048', new FacebookLink('reel')],
            'caption' => ['required', 'string', 'max:10000'],
            'group_ids' => ['required', 'array', 'list', 'min:1'],
            'group_ids.*' => ['bail', 'required', 'integer', 'distinct', Rule::exists('facebook_groups', 'id')],
        ], [
            'group_ids.required' => 'Select at least one group.',
        ]);

        $reel = DB::transaction(function () use ($data) {
            $urlKey = FacebookLink::reelKey($data['url']);
            $now = now();
            DB::table('reels')->upsert([
                [
                    'url_key' => $urlKey,
                    'title' => $data['title'],
                    'url' => $data['url'],
                    'caption' => $data['caption'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ], ['url_key'], ['url_key']);
            $reel = Reel::where('url_key', $urlKey)->firstOrFail();
            $groupIds = array_map('intval', $data['group_ids']);
            sort($groupIds);
            $rows = array_map(fn (int $groupId) => [
                'reel_id' => $reel->id,
                'facebook_group_id' => $groupId,
                'status' => ShareStatus::ToShare->value,
                'status_updated_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ], $groupIds);

            DB::table('reel_shares')->upsert($rows, ['reel_id', 'facebook_group_id'], ['facebook_group_id']);

            return $reel;
        }, 3);

        return redirect()->route('reels.show', $reel)->with('notice', 'Sharing checklist saved.');
    }

    public function show(Reel $reel): View
    {
        $reel->load(['shares' => fn ($query) => $query->with('group')->orderBy('id')]);

        return view('checklist', [
            'reel' => $reel,
            'nextShare' => $reel->shares->first(fn (ReelShare $share) => $share->status === ShareStatus::ToShare),
        ]);
    }

    public function updateShare(Request $request, Reel $reel, ReelShare $share): RedirectResponse
    {
        $data = $request->validateWithBag('share_'.$share->id, [
            'status' => ['required', Rule::enum(ShareStatus::class)],
            'post_url' => ['bail', 'nullable', 'url:https', 'max:2048', new FacebookLink('post')],
        ]);

        DB::transaction(function () use ($reel, $share, $data) {
            $entry = $reel->shares()->lockForUpdate()->findOrFail($share->id);
            $entry->fill($data);
            if ($entry->isDirty('status')) {
                $entry->status_updated_at = now();
            }
            $entry->save();
        });

        return redirect()->to(route('reels.show', $reel).'#share-'.$share->id, 303)
            ->with('notice', 'Checklist entry saved.');
    }
}
