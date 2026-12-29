<x-layout title="修正申請の承認" narrow>
    <h1>修正申請</h1>
    <x-error name="status" />
    <x-shift-summary :name="$correction->attendance->user->name" :date="$correction->attendance->work_date" :times="$correction"
        :reason="$correction->reason" :before="$correction->isPending() ? $correction->attendance : null">
        @if ($correction->isPending())
            <form method="post" action="{{ route('correction.approve', $correction) }}">
                @csrf
                @method('PATCH')
                <button class="button">承認</button>
            </form>
        @else
            <p class="locked">承認済み<small>{{ $correction->approved_at->format('Y/m/d H:i') }} {{ $correction->approver?->name }}</small></p>
        @endif
    </x-shift-summary>
    <p class="after-panel"><a href="{{ route('corrections.index') }}">申請一覧に戻る</a></p>
</x-layout>
