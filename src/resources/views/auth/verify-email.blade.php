<x-layout title="メール認証" narrow>
    <h1>メール認証のお願い</h1>
    <div class="panel is-centered">
        @if (session('status') === 'verification-link-sent')
            <p class="notice" role="status">認証メールを送り直しました。</p>
        @endif
        <p>{{ auth()->user()->email }} に認証メールを送りました。<br>メールの中のボタンを押すと、登録が完了します。</p>
        @if (config('attendance.mail_inbox_url'))
            <a class="button" href="{{ config('attendance.mail_inbox_url') }}">認証はこちらから</a>
        @endif
        <form method="post" action="{{ route('verification.send') }}">
            @csrf
            <button class="text-button">認証メールを再送する</button>
        </form>
    </div>
</x-layout>
