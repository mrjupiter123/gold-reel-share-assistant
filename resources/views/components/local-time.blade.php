@props(['value'])
<time datetime="{{ $value->toIso8601String() }}">{{ $value->copy()->setTimezone('Asia/Phnom_Penh')->format('d M Y, H:i') }} ICT</time>
