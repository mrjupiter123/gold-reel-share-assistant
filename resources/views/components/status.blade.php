@props(['status'])
<span class="status-pill status-{{ $status->value }}">{{ $status->label() }}</span>
