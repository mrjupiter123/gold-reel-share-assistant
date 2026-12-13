@extends('layout')
@section('title', 'Facebook groups')
@section('content')
    <div class="page-heading">
        <h1>Facebook groups</h1>
        <p>Save frequently used groups and keep their posting rules handy.</p>
    </div>
    <div class="split-layout">
        <section class="surface">
            <h2>Saved groups</h2>
            @forelse ($groups as $group)
                <article class="record-row">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h3 class="record-title mb-0">{{ $group->name }}</h3>
                            <span class="status-pill {{ $group->is_active ? 'status-shared' : 'status-skipped' }}">{{ $group->is_active ? 'Active' : 'Inactive' }}</span>
                        </div>
                        @if ($group->notes)
                            <p class="small text-secondary mb-2 mt-2 preserved-text">{{ $group->notes }}</p>
                        @endif
                        <a class="text-link small" href="{{ $group->url }}" target="_blank" rel="noopener noreferrer">Open Group ↗</a>
                    </div>
                    <a class="btn btn-outline-ink btn-sm" href="{{ route('groups.edit', $group) }}">Edit<span class="visually-hidden"> {{ $group->name }}</span></a>
                </article>
            @empty
                <div class="empty-state">No groups saved yet.</div>
            @endforelse
        </section>
        <section class="surface" id="group-form">
            <h2>{{ $editing ? 'Edit group' : 'Add a group' }}</h2>
            <form class="mt-3" method="post" action="{{ $editing ? route('groups.update', $editing) : route('groups.store') }}">
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif
                <div class="mb-3">
                    <label for="name" class="form-label">Group name</label>
                    <input id="name" name="name" class="form-control" maxlength="255" value="{{ old('name', $editing?->name) }}" required>
                </div>
                <div class="mb-3">
                    <label for="url" class="form-label">Facebook group URL</label>
                    <input type="url" id="url" name="url" class="form-control" maxlength="2048" placeholder="https://www.facebook.com/groups/…" value="{{ old('url', $editing?->url) }}" required>
                </div>
                <div class="mb-3">
                    <label for="is_active" class="form-label">Status</label>
                    <select name="is_active" id="is_active" class="form-select">
                        <option value="1" @selected((bool) old('is_active', $editing?->is_active ?? true))>Active</option>
                        <option value="0" @selected(! (bool) old('is_active', $editing?->is_active ?? true))>Inactive</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="notes" class="form-label">Posting notes <span class="optional">(optional)</span></label>
                    <textarea id="notes" name="notes" class="form-control" rows="3" maxlength="2000">{{ old('notes', $editing?->notes) }}</textarea>
                </div>
                <button type="submit" class="btn btn-gold">{{ $editing ? 'Save changes' : 'Add group' }}</button>
                @if ($editing)
                    <a class="btn btn-outline-ink" href="{{ route('groups.index') }}">Cancel</a>
                @endif
            </form>
        </section>
    </div>
@endsection
