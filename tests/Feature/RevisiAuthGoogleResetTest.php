<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class RevisiAuthGoogleResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_daftar_akun_publik_membuat_wali_kelas_menunggu_persetujuan_hingga_disetujui_admin(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Masuk dengan Google');

        $response = $this->post(route('register.submit'), [
            'nama' => 'Rina Kartika, S.Pd.',
            'email' => 'rina.wali@gmail.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');
        $this->assertGuest();

        $userBaru = User::where('email', 'rina.wali@gmail.com')->firstOrFail();
        $this->assertSame('wali_kelas', $userBaru->role);
        $this->assertFalse($userBaru->is_approved);

        // Belum bisa login sebelum disetujui Admin
        $loginGagal = $this->from(route('login'))->post(route('login.submit'), [
            'login' => 'rina.wali@gmail.com',
            'password' => 'rahasia123',
        ]);
        $loginGagal->assertRedirect(route('login'));
        $loginGagal->assertSessionHasErrors('login');
        $this->assertGuest();

        // Admin menyetujui dari menu Master Data > Pengguna sekaligus menetapkan Kelas VII-B
        $admin = User::where('username', 'admin')->firstOrFail();
        $kelasB = Kelas::where('nama', 'VII-B')->firstOrFail();

        $this->actingAs($admin)->get(route('master.pengguna.index'))->assertOk()->assertSee('Rina Kartika, S.Pd.');

        $this->actingAs($admin)->patch(route('master.pengguna.approve', $userBaru), [
            'role' => 'wali_kelas',
            'kelas_id' => $kelasB->id,
        ])->assertRedirect(route('master.pengguna.index'));

        $this->assertTrue($userBaru->fresh()->is_approved);
        $this->assertSame([$kelasB->id], $userBaru->fresh()->managedKelasIds());

        // Logout admin, lalu user baru kini berhasil login
        $this->post(route('logout'));

        $this->post(route('login.submit'), [
            'login' => 'rina.wali@gmail.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($userBaru->fresh());
    }

    public function test_login_google_membuat_wali_kelas_pending_untuk_email_baru_dan_menghubungkan_akun_lama(): void
    {
        // 1. User Google baru -> otomatis dibuat sebagai Wali Kelas menunggu persetujuan
        $googleBaru = Mockery::mock(SocialiteUser::class);
        $googleBaru->shouldReceive('getId')->andReturn('google-uid-9991');
        $googleBaru->shouldReceive('getEmail')->andReturn('guru.baru@gmail.com');
        $googleBaru->shouldReceive('getName')->andReturn('Dedi Kurniawan');
        $googleBaru->shouldReceive('getNickname')->andReturn(null);

        $providerMock1 = Mockery::mock(SocialiteProvider::class);
        $providerMock1->shouldReceive('user')->once()->andReturn($googleBaru);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($providerMock1);

        $resBaru = $this->get(route('auth.google.callback'));
        $resBaru->assertRedirect(route('login'));
        $resBaru->assertSessionHas('success');
        $this->assertGuest();

        $created = User::where('email', 'guru.baru@gmail.com')->firstOrFail();
        $this->assertSame('wali_kelas', $created->role);
        $this->assertFalse($created->is_approved);
        $this->assertSame('google-uid-9991', $created->google_id);

        // 2. User yang emailnya sudah terdaftar & disetujui -> langsung terhubung dan berhasil login
        $waliExisting = User::where('email', 'walikelas@sekolah.sch.id')->firstOrFail();
        $this->assertNull($waliExisting->google_id);

        $googleLama = Mockery::mock(SocialiteUser::class);
        $googleLama->shouldReceive('getId')->andReturn('google-uid-existing-1');
        $googleLama->shouldReceive('getEmail')->andReturn('walikelas@sekolah.sch.id');
        $googleLama->shouldReceive('getName')->andReturn($waliExisting->nama);
        $googleLama->shouldReceive('getNickname')->andReturn(null);

        $providerMock2 = Mockery::mock(SocialiteProvider::class);
        $providerMock2->shouldReceive('user')->once()->andReturn($googleLama);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($providerMock2);

        $resLama = $this->get(route('auth.google.callback'));
        $resLama->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($waliExisting->fresh());
        $this->assertSame('google-uid-existing-1', $waliExisting->fresh()->google_id);
    }

    public function test_lupa_kata_sandi_dan_reset_kata_sandi_berfungsi_penuh(): void
    {
        Notification::fake();

        $user = User::where('email', 'walikelas@sekolah.sch.id')->firstOrFail();

        $this->get(route('password.request'))->assertOk()->assertSee('Lupa Kata Sandi');

        $this->post(route('password.email'), [
            'email' => 'walikelas@sekolah.sch.id',
        ])->assertSessionHas('success');

        $capturedToken = null;
        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use (&$capturedToken) {
                $capturedToken = $notification->token;

                return $capturedToken !== '';
            }
        );

        $this->assertNotNull($capturedToken);

        $this->get(route('password.reset', ['token' => $capturedToken, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Atur Ulang Kata Sandi');

        $this->post(route('password.update'), [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'sandibaru789',
            'password_confirmation' => 'sandibaru789',
        ])->assertRedirect(route('login'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('sandibaru789', $user->fresh()->password));

        $this->post(route('login.submit'), [
            'login' => $user->email,
            'password' => 'sandibaru789',
        ])->assertRedirect(route('dashboard'));
    }
}
