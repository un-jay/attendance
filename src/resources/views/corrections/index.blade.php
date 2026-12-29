@use('App\Enums\CorrectionStatus')
<x-layout title="申請一覧">
    <h1>申請一覧</h1>
    <nav class="tabs" aria-label="申請の状態">
        @foreach (CorrectionStatus::cases() as $case)
            <a href="{{ route('corrections.index', ['status' => $case->value]) }}" @if ($case === $status) aria-current="page" @endif>{{ $case->label() }}</a>
        @endforeach
    </nav>
    @if ($requests->isEmpty())
        <p class="empty">{{ $status->label() }}の申請はありません。</p>
    @else
        <table class="sheet is-list">
            <thead><tr><th scope="col">状態</th><th scope="col">名前</th><th scope="col">対象日</th><th scope="col">申請理由</th><th scope="col">申請日</th><th scope="col"><span class="visually-hidden">詳細</span></th></tr></thead>
            <tbody>
                @foreach ($requests as $item)
                    <tr>
                        <td data-label="状態"><span class="tag">{{ $item->status->label() }}</span></td>
                        <td data-label="名前">{{ $item->attendance->user->name }}</td>
                        <td data-label="対象日">{{ $item->attendance->work_date->format('Y/m/d') }}</td>
                        <td data-label="申請理由" class="reason">{{ $item->reason }}</td>
                        <td data-label="申請日">{{ $item->created_at->format('Y/m/d') }}</td>
                        <td class="link"><a href="{{ auth()->user()->isAdmin() ? route('corrections.show', $item) : route('attendance.show', $item->attendance) }}">詳細</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $requests->links('components.pages') }}
    @endif
</x-layout>
