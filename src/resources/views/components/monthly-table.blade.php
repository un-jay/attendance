@props(['monthly', 'route', 'parameters' => []])
@php
    $days = $monthly->days();
    $scale = \App\Support\BandScale::covering($days->pluck('attendance'));
    $link = fn ($month) => route($route, [...$parameters, 'month' => $month->format('Y-m')]);
@endphp
<div class="period">
    <div class="pager">
        <a href="{{ $link($monthly->month->subMonth()) }}" rel="prev">前月</a>
        <h2>{{ $monthly->month->format('Y年n月') }}</h2>
        <a href="{{ $link($monthly->month->addMonth()) }}" rel="next">翌月</a>
    </div>
    <dl class="totals">
        <div><dt>勤務日数</dt><dd>{{ $monthly->workDays() }}<small>日</small></dd></div>
        <div><dt>勤務時間</dt><dd>{{ \App\Support\Duration::format($monthly->workMinutes()) }}</dd></div>
        <div><dt>残業</dt><dd>{{ \App\Support\Duration::format($monthly->overtimeMinutes()) }}</dd></div>
    </dl>
</div>
<table class="sheet">
    <thead>
        <tr>
            <th scope="col">日付</th><th scope="col">出勤</th><th scope="col">退勤</th><th scope="col">休憩</th><th scope="col">合計</th>
            <td class="band-cell"><x-band-axis :scale="$scale" /></td>
            <th scope="col"><span class="visually-hidden">詳細</span></th>
        </tr>
    </thead>
    <tbody>
        @foreach ($days as ['date' => $date, 'attendance' => $attendance])
            <tr @class(['is-off' => ! $attendance, 'is-today' => $date->isToday(), 'is-saturday' => $date->isSaturday(), 'is-sunday' => $date->isSunday()])>
                <th scope="row" class="day"><span>{{ $date->format('j') }}</span>{{ $date->isoFormat('dd') }}</th>
                <x-attendance-cells :attendance="$attendance" />
                <td class="band-cell"><x-band :attendance="$attendance" :scale="$scale" :until="$attendance?->isOngoing(now()) ? now() : null" /></td>
                <td class="link">@if ($attendance)<a href="{{ route('attendance.show', $attendance) }}" aria-label="{{ $date->format('n月j日') }}の詳細">詳細</a>@endif</td>
            </tr>
        @endforeach
    </tbody>
</table>
