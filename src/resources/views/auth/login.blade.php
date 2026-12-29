<x-layout title="ログイン" narrow>
    <h1>ログイン</h1>
    <form class="panel" method="post" action="{{ route('login') }}" novalidate>
        @csrf
        <x-field name="email" label="メールアドレス" type="email" autocomplete="username" />
        <x-field name="password" label="パスワード" type="password" autocomplete="current-password" />
        <button class="button">ログインする</button>
    </form>
    <p class="after-panel"><a href="{{ route('register') }}">会員登録はこちら</a><a href="{{ route('admin.login') }}">管理者の方はこちら</a></p>
    @includeWhen(config('attendance.demo'), 'auth.demo')
</x-layout>
