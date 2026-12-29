@use('Database\Seeders\DatabaseSeeder')
<section class="demo">
    <h2>見本のアカウントで試す</h2>
    <ul>
        @foreach (DatabaseSeeder::ACCOUNTS as $email => [$name, $state])
            <li>
                <form method="post" action="{{ route('login') }}">
                    @csrf
                    <input type="hidden" name="email" value="{{ $email }}">
                    <input type="hidden" name="password" value="{{ DatabaseSeeder::PASSWORD }}">
                    <button><span>{{ $state }}</span>{{ $name }}</button>
                </form>
            </li>
        @endforeach
        <li>
            <form method="post" action="{{ route('admin.login') }}">
                @csrf
                <input type="hidden" name="email" value="{{ DatabaseSeeder::ADMIN_EMAIL }}">
                <input type="hidden" name="password" value="{{ DatabaseSeeder::PASSWORD }}">
                <button><span>管理者</span>小林 はるか</button>
            </form>
        </li>
    </ul>
    <p>名前と勤怠は架空のものです。登録や打刻の内容は、アプリが再起動すると最初の状態に戻ります。実在の個人情報は入力しないでください。</p>
    <form method="post" action="{{ route('demo.reset') }}">
        @csrf
        <button class="text-button">今すぐ最初の状態に戻す</button>
    </form>
</section>
