@props(['title', 'narrow' => false])
@php
    $user = auth()->user();
    $links = match (true) {
        $user === null => [],
        $user->isAdmin() => [
            '勤怠一覧' => ['admin.attendance.index', ['admin.attendance.*']],
            'スタッフ' => ['admin.staff.index', ['admin.staff.*']],
            '申請' => ['corrections.index', ['corrections.*']],
        ],
        default => [
            '打刻' => ['attendance.create', ['attendance.create']],
            '勤怠一覧' => ['attendance.index', ['attendance.index', 'attendance.show']],
            '申請' => ['corrections.index', ['corrections.*']],
        ],
    };
    $links = $user && ! $user->hasVerifiedEmail() ? [] : $links;
@endphp
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | つむぎ</title>
    <link rel="icon" href="{{ asset('images/icon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=M+PLUS+Rounded+1c:wght@400;500&family=Zen+Maru+Gothic:wght@400&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <a class="skip-link" href="#main">本文へ移動</a>
    <header class="site-header">
        <a class="brand" href="{{ url('/') }}">
            <svg viewBox="0 0 34 28" width="34" height="28" aria-hidden="true"><path d="M3 6h28M3 14h12M22 14h9M3 22h28" stroke="#f3dfbd" stroke-width="3" stroke-linecap="round"/></svg>
            つむぎ
        </a>
        @auth
            @if ($links)
                <nav class="site-nav" aria-label="メニュー">
                    @foreach ($links as $label => [$route, $patterns])
                        <a href="{{ route($route) }}" @if (request()->routeIs(...$patterns)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
            <div class="account">
                <span class="account-name">{{ $user->name }}@if ($user->isAdmin())<small>管理者</small>@endif</span>
                <form method="post" action="{{ $user->isAdmin() ? route('admin.logout') : route('logout') }}">
                    @csrf
                    <button class="logout">ログアウト</button>
                </form>
            </div>
        @endauth
    </header>
    <main id="main" @class(['narrow' => $narrow])>
        @if (session('success'))
            <p class="notice" role="status">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="notice is-error" role="alert">{{ session('error') }}</p>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
