@extends('layout')
@section('title', $reel->title)
@section('content')
    <div class="page-heading d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
            <a class="text-link small" href="{{ route('reels.index') }}">← Reel history</a>
            <h1 class="mt-2">{{ $reel->title }}</h1>
            <p class="mb-0">Saved <x-local-time :value="$reel->created_at" /></p>
        </div>
        <a class="btn btn-gold" href="{{ $reel->url }}" target="_blank" rel="noopener noreferrer">Open Original Reel ↗</a>
    </div>
    <section class="surface mb-4">
        <h2>Khmer caption</h2>
        <p class="preserved-text khmer mb-0 mt-3" lang="km">{{ $reel->caption }}</p>
        <textarea id="copy-text" class="form-control mt-3" aria-label="Caption and Reel link" readonly hidden>{{ $reel->caption . "\n\n" . $reel->url }}</textarea>
        <p id="copy-result" class="text-secondary small mb-0" role="status"></p>
    </section>
    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
        <div>
            <h2 class="mb-1">Sharing checklist</h2>
            <span class="small text-secondary">{{ $reel->shares->where('status', \App\Enums\ShareStatus::Shared)->count() }} of {{ $reel->shares->count() }} shared</span>
        </div>
        @if ($nextShare)
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span id="next-group" class="small text-secondary text-break">Next group: {{ $nextShare->group->name }}</span>
                <a class="btn btn-gold" href="{{ $nextShare->group->url }}" target="_blank" rel="noopener noreferrer"
                    data-copy-caption data-share-next="status-{{ $nextShare->id }}" aria-describedby="next-group">Share Next <span aria-hidden="true">↗</span></a>
            </div>
        @else
            <span class="small text-secondary">No groups marked To Share.</span>
        @endif
    </div>
    <div class="checklist-stack">
        @foreach ($reel->shares as $share)
            @php($rowErrors = $errors->getBag('share_'.$share->id))
            <article class="surface check-row" id="share-{{ $share->id }}">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <h3 class="mb-0">{{ $share->group->name }}</h3>
                        <x-status :status="$share->status" />
                    </div>
                    <p class="small text-secondary mb-2">Status updated <x-local-time :value="$share->status_updated_at" /></p>
                    @if ($share->group->notes)
                        <p class="preserved-text text-secondary small mb-3">{{ $share->group->notes }}</p>
                    @endif
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a class="btn btn-outline-ink btn-sm" href="{{ $share->group->url }}" target="_blank" rel="noopener noreferrer">Open Group ↗</a>
                        <button type="button" class="btn btn-outline-ink btn-sm" data-copy-caption>Copy Caption + Reel Link</button>
                        @if ($share->post_url)
                            <a class="btn btn-outline-ink btn-sm" href="{{ $share->post_url }}" target="_blank" rel="noopener noreferrer">Open group post ↗</a>
                        @endif
                    </div>
                </div>
                <form method="post" action="{{ route('shares.update', [$reel, $share]) }}" class="status-form">
                    @csrf
                    @method('PATCH')
                    @if ($rowErrors->any())
                        <ul class="small text-danger mb-2" role="alert">
                            @foreach ($rowErrors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div>
                        <label for="status-{{ $share->id }}" class="form-label">Status</label>
                        <select class="form-select" name="status" id="status-{{ $share->id }}">
                            @foreach (\App\Enums\ShareStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(($rowErrors->any() ? old('status') : $share->status->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="post-{{ $share->id }}" class="form-label">Group post URL <span class="optional">(optional)</span></label>
                        <input class="form-control" type="url" name="post_url" id="post-{{ $share->id }}" value="{{ $rowErrors->any() ? old('post_url') : $share->post_url }}" maxlength="2048">
                    </div>
                    <button type="submit" class="btn btn-gold">Save</button>
                </form>
            </article>
        @endforeach
    </div>
@endsection
