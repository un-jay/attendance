@props(['name', 'date', 'times', 'reason' => null, 'before' => null])
@php
    $label = fn ($at) => $at === null ? '' : ($at->isSameDay($date) ? '' : '翌').$at->format('H:i');
    $range = fn ($from, $to) => $label($from).' 〜 '.$label($to);
    $break = fn ($shift, $i) => ($b = $shift->breaks->values()->get($i)) ? $range($b->start_at, $b->end_at) : 'なし';
@endphp
<div class="panel">
    <dl class="rows">
        <div><dt>名前</dt><dd>{{ $name }}</dd></div>
        <div><dt>日付</dt><dd>{{ $date->isoFormat('YYYY年M月D日(dd)') }}</dd></div>
        <div>
            <dt>出勤・退勤</dt>
            <dd>{{ $range($times->clock_in_at, $times->clock_out_at) }}
                @if ($before)<small>今の記録: {{ $range($before->clock_in_at, $before->clock_out_at) }}</small>@endif</dd>
        </div>
        @for ($i = 0; $i < max(1, $times->breaks->count(), $before?->breaks->count() ?? 0); $i++)
            <div>
                <dt>休憩{{ $i + 1 }}</dt>
                <dd>{{ $break($times, $i) }}
                    @if ($before)<small>今の記録: {{ $break($before, $i) }}</small>@endif</dd>
            </div>
        @endfor
        @if ($reason !== null)<div><dt>備考</dt><dd class="reason">{{ $reason }}</dd></div>@endif
    </dl>
    {{ $slot }}
</div>
