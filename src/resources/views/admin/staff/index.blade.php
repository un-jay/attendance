<x-layout title="スタッフ一覧">
    <h1>スタッフ一覧</h1>
    <table class="sheet is-list">
        <thead><tr><th scope="col">名前</th><th scope="col">メールアドレス</th><th scope="col">月次勤怠</th></tr></thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <td data-label="名前">{{ $user->name }}</td>
                    <td data-label="メール">{{ $user->email }}</td>
                    <td class="link"><a href="{{ route('admin.staff.show', $user) }}" aria-label="{{ $user->name }}さんの月次勤怠">詳細</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    {{ $users->links('components.pages') }}
</x-layout>
