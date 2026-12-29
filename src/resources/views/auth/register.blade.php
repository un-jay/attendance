<x-layout title="会員登録" narrow>
    <h1>会員登録</h1>
    <form class="panel" method="post" action="{{ route('register') }}" novalidate>
        @csrf
        <x-field name="name" label="お名前" autocomplete="name" />
        <x-field name="email" label="メールアドレス" type="email" autocomplete="username" />
        <x-field name="password" label="パスワード" type="password" autocomplete="new-password" />
        <x-field name="password_confirmation" label="パスワード(確認)" type="password" autocomplete="new-password" />
        <button class="button">登録する</button>
    </form>
    <p class="after-panel"><a href="{{ route('login') }}">ログインはこちら</a></p>
</x-layout>
