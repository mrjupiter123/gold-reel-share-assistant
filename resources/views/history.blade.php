@extends('layout')
@section('title', 'Reel history')
@section('content')
    <div class="page-heading d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
            <h1>Reel history</h1>
            <p class="mb-0">See the latest status for each group you selected.</p>
        </div>
        <a class="btn btn-gold" href="{{ route('dashboard') }}">New checklist</a>
    </div>
    <div class="checklist-stack">
        @forelse ($reels as $reel)
            <article class="surface">
                <div class="history-heading">
                    <div>
                        <h2>{{ $reel->title }}</h2>
                        <div class="small text-secondary"><x-local-time :value="$reel->created_at" /></div>
                    </div>
                    <a class="btn btn-outline-ink btn-sm" href="{{ route('reels.show', $reel) }}">Open checklist <span aria-hidden="true">→</span></a>
                </div>
                <ul class="list-unstyled mb-0 mt-3">
                    @foreach ($reel->shares as $share)
                        <li class="history-row">
                            <span>{{ $share->group->name }}</span>
                            <x-status :status="$share->status" />
                            <span class="small text-secondary"><x-local-time :value="$share->status_updated_at" /></span>
                        </li>
                    @endforeach
                </ul>
            </article>
        @empty
            <div class="surface empty-state">No Reels saved yet. Create a sharing checklist from the dashboard.</div>
        @endforelse
    </div>
    @if ($reels->hasPages())
        <div class="mt-4">{{ $reels->links('pagination::bootstrap-5') }}</div>
    @endif
@endsection
