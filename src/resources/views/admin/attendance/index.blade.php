@php($scale = \App\Support\BandScale::covering($attendances))
<x-layout title="勤怠一覧">
    <h1 class="visually-hidden">全員の勤怠</h1>
    @if ($forgottenCount > 0)
        <p class="notice is-error">退勤の押し忘れが{{ $forgottenCount }}件あります。<a href="{{ route('admin.attendance.forgotten') }}">確認する</a></p>
    @endif
    <div class="period">
        <div class="pager">
            <a href="{{ route('admin.attendance.index', ['date' => $date->subDay()->format('Y-m-d')]) }}" rel="prev">前日</a>
            <h2>{{ $date->isoFormat('YYYY年M月D日(dd)') }}</h2>
            <a href="{{ route('admin.attendance.index', ['date' => $date->addDay()->format('Y-m-d')]) }}" rel="next">翌日</a>
        </div>
    </div>
    @if ($attendances->isEmpty())
        <p class="empty">この日の勤怠はありません。</p>
    @else
        <table class="sheet by-person">
            <thead>
                <tr>
                    <th scope="col">名前</th><th scope="col">出勤</th><th scope="col">退勤</th><th scope="col">休憩</th><th scope="col">合計</th>
                    <td class="band-cell"><x-band-axis :scale="$scale" /></td>
                    <th scope="col"><span class="visually-hidden">詳細</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($attendances as $attendance)
                    <tr>
                        <th scope="row" class="person">{{ $attendance->user->name }}</th>
                        <x-attendance-cells :attendance="$attendance" />
                        <td class="band-cell"><x-band :attendance="$attendance" :scale="$scale" :until="$attendance->isOngoing(now()) ? now() : null" /></td>
                        <td class="link"><a href="{{ route('attendance.show', $attendance) }}" aria-label="{{ $attendance->user->name }}さんの詳細">詳細</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-layout>
