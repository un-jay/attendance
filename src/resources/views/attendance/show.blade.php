@php
    $pending = $attendance->pendingCorrection;
    $isAdmin = auth()->user()->isAdmin();
    $breaks = old('breaks', $attendance->breaks->map(fn ($break) => [
        'start' => $break->start_at->format('H:i'), 'end' => $break->end_at?->format('H:i'),
    ])->all());
    // 休憩の回数分に加えて、追加用の空欄を1つ出す
    $breaks = array_values(array_filter($breaks, fn ($break) => filled($break['start'] ?? null) || filled($break['end'] ?? null)));
    $breaks[] = ['start' => null, 'end' => null];
@endphp
<x-layout title="勤怠詳細" narrow>
    <h1>勤怠詳細</h1>
    @if ($pending)
        <x-shift-summary :name="$attendance->user->name" :date="$attendance->work_date" :times="$pending" :reason="$pending->reason" />
        <p class="locked">承認待ちのため修正はできません。@if ($isAdmin)<a href="{{ route('corrections.show', $pending) }}">申請を確認する</a>@endif</p>
    @else
        <form class="panel" method="post" action="{{ route('attendance.correct', $attendance) }}" novalidate>
            @csrf
            @method('PATCH')
            <dl class="rows">
                <div><dt>名前</dt><dd>{{ $attendance->user->name }}</dd></div>
                <div>
                    <dt>@if ($isAdmin)<label for="work_date">日付</label>@else 日付 @endif</dt>
                    <dd>
                        @if ($isAdmin)
                            <input id="work_date" name="work_date" type="date" value="{{ old('work_date', $attendance->work_date->format('Y-m-d')) }}">
                            <x-error name="work_date" />
                        @else
                            {{ $attendance->work_date->isoFormat('YYYY年M月D日(dd)') }}
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>出勤・退勤</dt>
                    <dd>
                        <span class="range">
                            <input name="clock_in" type="time" aria-label="出勤" value="{{ old('clock_in', $attendance->clock_in_at->format('H:i')) }}">
                            <span>〜</span>
                            <input name="clock_out" type="time" aria-label="退勤" value="{{ old('clock_out', $attendance->clock_out_at?->format('H:i')) }}">
                        </span>
                        <label class="check"><input name="ends_next_day" type="checkbox" value="1" @checked(old() ? old('ends_next_day') : $attendance->endsNextDay())>翌日に退勤</label>
                        <x-error name="clock_in" />
                        @unless ($errors->has('clock_in'))<x-error name="clock_out" />@endunless
                    </dd>
                </div>
                @foreach ($breaks as $index => $break)
                    <div>
                        <dt>休憩{{ $index + 1 }}</dt>
                        <dd>
                            <span class="range">
                                <input name="breaks[{{ $index }}][start]" type="time" aria-label="休憩{{ $index + 1 }}の開始" value="{{ $break['start'] ?? '' }}">
                                <span>〜</span>
                                <input name="breaks[{{ $index }}][end]" type="time" aria-label="休憩{{ $index + 1 }}の終了" value="{{ $break['end'] ?? '' }}">
                            </span>
                            <x-error :name="'breaks.'.$index.'.start'" />
                            @unless ($errors->has('breaks.'.$index.'.start'))<x-error :name="'breaks.'.$index.'.end'" />@endunless
                        </dd>
                    </div>
                @endforeach
                <div>
                    <dt><label for="reason">備考</label></dt>
                    <dd>
                        <textarea id="reason" name="reason" rows="3" maxlength="255">{{ old('reason') }}</textarea>
                        <x-error name="reason" />
                    </dd>
                </div>
            </dl>
            <button class="button">{{ $isAdmin ? '修正' : '修正を申請する' }}</button>
        </form>
    @endif
    @if ($history->isNotEmpty())
        <section class="history">
            <h2>修正の記録</h2>
            <ul>
                @foreach ($history as $record)
                    <li>
                        <span class="tag">{{ $record->status->label() }}</span>
                        <p>{{ $record->reason }}<small>{{ $record->created_at->format('Y/m/d H:i') }}@if ($record->approver) 承認: {{ $record->approver->name }}@endif</small></p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layout>
