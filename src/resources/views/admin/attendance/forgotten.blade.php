<x-layout title="退勤の押し忘れ">
    <h1>退勤の押し忘れ</h1>
    @if ($attendances->isEmpty())
        <p class="empty">退勤の押し忘れはありません。</p>
    @else
        <table class="sheet is-list">
            <thead><tr><th scope="col">名前</th><th scope="col">日付</th><th scope="col">出勤</th><th scope="col"><span class="visually-hidden">詳細</span></th></tr></thead>
            <tbody>
                @foreach ($attendances as $attendance)
                    <tr>
                        <td data-label="名前">{{ $attendance->user->name }}</td>
                        <td data-label="日付">{{ $attendance->work_date->isoFormat('YYYY/MM/DD(dd)') }}</td>
                        <td data-label="出勤">{{ $attendance->clock_in_at->format('H:i') }}</td>
                        <td class="link"><a href="{{ route('attendance.show', $attendance) }}">詳細</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $attendances->links('components.pages') }}
    @endif
</x-layout>
