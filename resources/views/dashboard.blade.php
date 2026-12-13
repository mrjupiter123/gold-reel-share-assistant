@extends('layout')
@section('title', 'Dashboard')
@section('content')
    <section class="intro">
        <div>
            <h1>Sharing dashboard</h1>
            <p>Prepare today’s gold price Reel and track where you share it.</p>
        </div>
        <a href="{{ route('reels.index') }}" class="btn btn-outline-header">View history <span aria-hidden="true">→</span></a>
    </section>
    <form action="{{ route('reels.store') }}" method="post">
        @csrf
        <div class="split-layout">
            <section class="surface">
                <h2>New Reel</h2>
                <p class="section-description">Use the link to a Reel you’ve already published.</p>
                <div class="mb-3">
                    <label for="url" class="form-label">Facebook Reel URL</label>
                    <input type="url" id="url" name="url" class="form-control" value="{{ old('url') }}" placeholder="https://www.facebook.com/reel/…" maxlength="2048" required>
                </div>
                <div class="mb-3">
                    <label for="title" class="form-label">Title</label>
                    <input id="title" name="title" class="form-control" value="{{ old('title') }}" placeholder="Daily gold prices" maxlength="255" required>
                </div>
                <div>
                    <label for="caption" class="form-label">Khmer caption</label>
                    <textarea id="caption" name="caption" class="form-control khmer" lang="km" rows="5" maxlength="10000" placeholder="បញ្ចូលចំណងជើងជាភាសាខ្មែរ" required>{{ old('caption') }}</textarea>
                </div>
            </section>
            <section class="surface d-flex flex-column">
                <div class="d-flex align-items-baseline justify-content-between gap-2 flex-wrap">
                    <h2>Facebook groups</h2>
                    <a class="text-link" href="{{ route('groups.index') }}">Manage groups</a>
                </div>
                @if ($groups->isEmpty())
                    <div class="empty-state">Add a Facebook group to start a checklist.</div>
                    <a href="{{ route('groups.index') }}" class="btn btn-outline-ink align-self-start mt-3">Add a group</a>
                @else
                    <p class="section-description">Active groups are selected by default.</p>
                    <fieldset class="group-picker">
                        <legend class="visually-hidden">Groups to include</legend>
                        @php($selected = (array) old('group_ids', []))
                        @foreach ($groups as $group)
                            <label class="pick-row">
                                <input type="checkbox" name="group_ids[]" value="{{ $group->id }}" class="form-check-input"
                                    @checked(session()->hasOldInput() ? in_array($group->id, $selected) : $group->is_active)>
                                <span>{{ $group->name }}</span>
                                @unless ($group->is_active)
                                    <span class="status-pill status-skipped ms-auto">Inactive</span>
                                @endunless
                            </label>
                        @endforeach
                    </fieldset>
                    <div class="pt-4 mt-auto">
                        <button type="submit" class="btn btn-gold w-100">Create sharing checklist <span aria-hidden="true">→</span></button>
                    </div>
                @endif
            </section>
        </div>
    </form>
    <section class="surface mt-4">
        <div class="d-flex align-items-baseline justify-content-between gap-3">
            <h2>Recent Reels</h2>
            <a class="text-link" href="{{ route('reels.index') }}">All history</a>
        </div>
        @forelse ($recent as $reel)
            <div class="record-row">
                <div>
                    <a class="record-title" href="{{ route('reels.show', $reel) }}">{{ $reel->title }}</a>
                    <div class="small text-secondary"><x-local-time :value="$reel->created_at" /></div>
                </div>
                <span class="small text-secondary">{{ $reel->shared_count }} of {{ $reel->shares_count }} shared</span>
            </div>
        @empty
            <div class="empty-state mb-0">Your saved Reels will appear here.</div>
        @endforelse
    </section>
@endsection
