@props(['attendance' => null, 'scale', 'until' => null])
@php
    // 時刻は表の文字でも読めるので、帯は読み上げの対象から外す
    $end = $attendance?->clock_out_at ?? $until;
@endphp
<span {{ $attributes->class(['band', 'is-empty' => $attendance === null]) }} aria-hidden="true">
    @if ($attendance && $end)
        @php($work = $scale->segment($attendance, $attendance->clock_in_at, $end))
        <i @class(['work', 'is-live' => $attendance->clock_out_at === null]) style="left:{{ $work['left'] }}%;width:{{ $work['width'] }}%"></i>
        @foreach ($attendance->breaks as $break)
            @if ($break->end_at ?? $until)
                @php($rest = $scale->segment($attendance, $break->start_at, $break->end_at ?? $until))
                <i class="rest" style="left:{{ $rest['left'] }}%;width:{{ $rest['width'] }}%"></i>
            @endif
        @endforeach
    @endif
</span>
