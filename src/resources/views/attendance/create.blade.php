@use('App\Enums\WorkStatus')
@php
    $until = $attendance?->clock_out_at ?? now()->startOfMinute();
    $scale = \App\Support\BandScale::covering([$attendance]);
@endphp
<x-layout title="打刻">
    <h1 class="visually-hidden">打刻</h1>
    @if ($forgotten->isNotEmpty())
        <div class="notice is-error">
            <p>退勤が記録されていない日があります。詳細から修正を申請してください。</p>
            <ul>
                @foreach ($forgotten as $record)
                    <li><a href="{{ route('attendance.show', $record) }}">{{ $record->work_date->isoFormat('M月D日(dd)') }}の詳細</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    <section class="clock">
        <p class="status">{{ $status->value }}</p>
        <time id="clock-time" datetime="{{ now()->toIso8601String() }}">{{ now()->format('H:i') }}</time>
        <p class="clock-date" id="clock-date">{{ now()->isoFormat('YYYY年M月D日(dd)') }}</p>
        <x-band-axis :scale="$scale" :step="3" />
        <x-band class="is-large" :attendance="$attendance" :scale="$scale" :until="$until" />
        @if ($attendance)
            <p class="so-far">{{ $status === WorkStatus::Finished ? '今日の勤務' : 'ここまでの勤務' }}
                <span>{{ \App\Support\Duration::format($attendance->minutesUntil($until)) }}</span></p>
        @endif
        <div class="punches">
            @switch($status)
                @case(WorkStatus::Off)
                    <x-punch route="punch.clock-in">出勤</x-punch>
                    @break
                @case(WorkStatus::Working)
                    <x-punch route="punch.clock-out">退勤</x-punch>
                    <x-punch route="punch.break-start" sub>休憩入</x-punch>
                    @break
                @case(WorkStatus::OnBreak)
                    <x-punch route="punch.break-end" sub>休憩戻</x-punch>
                    @break
                @case(WorkStatus::Finished)
                    <p class="finished">お疲れ様でした。</p>
            @endswitch
        </div>
    </section>
    @if ($attendance)
        <ol class="punch-log">
            <li><span>出勤</span>{{ $attendance->clock_in_at->format('H:i') }}</li>
            @foreach ($attendance->breaks as $break)
                <li><span>休憩入</span>{{ $break->start_at->format('H:i') }}</li>
                @if ($break->end_at)<li><span>休憩戻</span>{{ $break->end_at->format('H:i') }}</li>@endif
            @endforeach
            @if ($attendance->clock_out_at)<li><span>退勤</span>{{ $attendance->clockOutLabel() }}</li>@endif
        </ol>
    @endif
    <script src="{{ asset('js/clock.js') }}?v={{ filemtime(public_path('js/clock.js')) }}" defer></script>
</x-layout>
