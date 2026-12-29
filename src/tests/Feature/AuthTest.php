<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $changes = [])
    {
        return $this->post('/register', array_merge([
            'name' => '青木 みのり', 'email' => 'minori@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ], $changes));
    }

    #[DataProvider('invalidRegistrations')]
    public function test_registration_explains_what_is_missing(array $changes, string $field, string $message): void
    {
        $this->register($changes)->assertSessionHasErrors([$field => $message]);
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public static function invalidRegistrations(): array
    {
        return [
            [['name' => ''], 'name', 'お名前を入力してください'],
            [['email' => ''], 'email', 'メールアドレスを入力してください'],
            [['email' => 'abc'], 'email', 'メールアドレスの形式で入力してください'],
            [['password' => '', 'password_confirmation' => ''], 'password', 'パスワードを入力してください'],
            [['password' => 'pass123', 'password_confirmation' => 'pass123'], 'password', 'パスワードは8文字以上で入力してください'],
            [['password_confirmation' => 'different1'], 'password_confirmation', 'パスワードと一致しません'],
        ];
    }

    public function test_a_new_user_confirms_the_email_address_before_punching(): void
    {
        Notification::fake();
        config(['attendance.mail_inbox_url' => 'http://localhost:8025']);

        $this->register(['role' => 'admin'])->assertRedirect('/');
        $user = User::sole();
        $this->assertFalse($user->isAdmin());
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get('/attendance')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk()->assertSee('認証はこちらから')->assertSee('http://localhost:8025');
        $this->post('/email/verification-notification')->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentToTimes($user, VerifyEmail::class, 2);

        $this->followingRedirects()
            ->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]))
            ->assertOk()->assertSee('勤務外');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    #[DataProvider('loginPages')]
    public function test_login_explains_errors(string $url): void
    {
        User::factory()->create(['email' => 'staff@example.com']);
        $this->get($url)->assertOk();
        $this->post($url, ['email' => '', 'password' => ''])->assertSessionHasErrors([
            'email' => 'メールアドレスを入力してください', 'password' => 'パスワードを入力してください',
        ]);
        $this->post($url, ['email' => 'staff@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'ログイン情報が登録されていません']);
        $this->assertGuest();
    }

    public static function loginPages(): array
    {
        return [['/login'], ['/admin/login']];
    }

    public function test_each_role_logs_in_from_its_own_page_only(): void
    {
        $staff = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->post('/admin/login', ['email' => $staff->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->followingRedirects()->post('/login', ['email' => $staff->email, 'password' => 'password'])->assertSee('勤務外');
        $this->assertAuthenticatedAs($staff);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/attendance/list');
        $this->assertAuthenticatedAs($admin);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_too_many_attempts_are_stopped(): void
    {
        foreach (['/login', '/admin/login'] as $url) {
            foreach (range(1, 10) as $ignored) {
                $this->post($url, ['email' => $url.'@example.com', 'password' => 'wrong-password']);
            }
            $this->post($url, ['email' => $url.'@example.com', 'password' => 'wrong-password'])->assertTooManyRequests();
        }
    }

    public function test_guests_are_sent_to_the_matching_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/attendance/list')->assertRedirect('/login');
        $this->get('/admin/staff/list')->assertRedirect('/admin/login');
    }

    public function test_sample_accounts_appear_only_in_demo_mode(): void
    {
        $this->get('/login')->assertDontSee('見本のアカウント');
        $this->post('/demo/reset')->assertNotFound();

        config(['attendance.demo' => true]);
        $this->travelTo('2026-12-29 15:00');
        $this->from('/login')->post('/demo/reset')->assertRedirect('/login');
        $this->get('/login')->assertSee('見本のアカウント');

        foreach (['before@example.com' => '勤務外', 'working@example.com' => '出勤中', 'finished@example.com' => '退勤済'] as $email => $status) {
            $this->followingRedirects()->post('/login', ['email' => $email, 'password' => DatabaseSeeder::PASSWORD])->assertSee($status);
            auth()->logout();
        }

        $this->register();
        $this->get('/attendance')->assertOk();
    }
}
