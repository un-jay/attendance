<x-layout title="管理者ログイン" narrow>
    <h1>管理者ログイン</h1>
    <form class="panel" method="post" action="{{ route('admin.login') }}" novalidate>
        @csrf
        <x-field name="email" label="メールアドレス" type="email" autocomplete="username" />
        <x-field name="password" label="パスワード" type="password" autocomplete="current-password" />
        <button class="button">管理者ログインする</button>
    </form>
    <p class="after-panel"><a href="{{ route('login') }}">一般の方はこちら</a></p>
    @includeWhen(config('attendance.demo'), 'auth.demo')
</x-layout>
