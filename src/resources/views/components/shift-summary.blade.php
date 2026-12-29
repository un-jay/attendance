@props(['name', 'date', 'times', 'reason' => null, 'before' => null])
@php
    $label = fn ($at) => $at === null ? '' : ($at->isSameDay($date) ? '' : '翌').$at->format('H:i');
    $range = fn ($from, $to) => $label($from).' 〜 '.$label($to);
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
        @forelse ($times->breaks as $break)
            <div>
                <dt>休憩{{ $loop->iteration }}</dt>
                <dd>{{ $range($break->start_at, $break->end_at) }}
                    @if ($before && $loop->last)<small>今の記録: {{ $before->breaks->map(fn ($b) => $range($b->start_at, $b->end_at))->join('、') ?: 'なし' }}</small>@endif</dd>
            </div>
        @empty
            <div><dt>休憩</dt><dd>なし @if ($before)<small>今の記録: {{ $before->breaks->map(fn ($b) => $range($b->start_at, $b->end_at))->join('、') ?: 'なし' }}</small>@endif</dd></div>
        @endforelse
        @if ($reason !== null)<div><dt>備考</dt><dd class="reason">{{ $reason }}</dd></div>@endif
    </dl>
    {{ $slot }}
</div>
