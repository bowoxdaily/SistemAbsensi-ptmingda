<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Contracts\Factory;

beforeEach(function () {
    foreach (['personal_access_tokens', 'employees', 'users'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('google_id')->nullable();
        $table->string('password')->nullable();
        $table->string('role')->default('karyawan');
        $table->string('status')->default('aktif');
        $table->string('profile_photo')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('employees', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('name')->nullable();
        $table->string('status')->default('active');
        $table->timestamps();
    });

    Schema::create('personal_access_tokens', function (Blueprint $table) {
        $table->id();
        $table->morphs('tokenable');
        $table->string('name');
        $table->string('token', 64)->unique();
        $table->text('abilities')->nullable();
        $table->timestamp('last_used_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->timestamps();
    });

    config()->set('services.google.client_id', 'web-client-id');
    config()->set('services.google.client_secret', 'secret');
    config()->set('services.google.android_client_id', 'android-client-id');
});

function fakeGoogleToken(string $aud = 'android-client-id'): void
{
    Http::fake([
        'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
            'aud' => $aud,
            'email' => 'karyawan@example.com',
            'sub' => 'google-sub-1',
        ]),
    ]);
}

function fakeSocialite(string $email = 'karyawan@example.com'): void
{
    $googleUser = (new Laravel\Socialite\Two\User)->map([
        'id' => 'google-sub-1',
        'email' => $email,
        'name' => 'Karyawan Contoh',
    ]);

    $provider = new class($googleUser)
    {
        public function __construct(private Laravel\Socialite\Two\User $user) {}

        public function stateless(): self
        {
            return $this;
        }

        public function userFromToken(string $token): Laravel\Socialite\Two\User
        {
            return $this->user;
        }
    };

    $factory = Mockery::mock(Factory::class);
    $factory->shouldReceive('driver')->andReturn($provider);

    app()->instance(Factory::class, $factory);
}

test('menolak id_token yang audience-nya tidak terdaftar', function () {
    fakeGoogleToken(aud: 'client-id-tidak-dikenal');

    $this->postJson('/api/auth/google/mobile', ['id_token' => 'opaque-token'])
        ->assertStatus(401);

    expect(User::count())->toBe(0);
});

test('menolak audience match-all saat config client id kosong', function () {
    config()->set('services.google.client_id', null);
    config()->set('services.google.android_client_id', null);

    fakeGoogleToken(aud: 'android-client-id');

    $this->postJson('/api/auth/google/mobile', ['id_token' => 'opaque-token'])
        ->assertStatus(401);

    expect(User::count())->toBe(0);
});

test('tidak membuat user baru untuk akun Google yang belum terdaftar', function () {
    fakeGoogleToken();
    fakeSocialite();

    $this->postJson('/api/auth/google/mobile', ['id_token' => 'opaque-token'])
        ->assertStatus(404);

    expect(User::count())->toBe(0);
});

test('menolak user nonaktif walau akun Google valid', function () {
    $nonaktif = User::create([
        'name' => 'Karyawan Nonaktif',
        'email' => 'karyawan@example.com',
        'password' => 'secret',
    ]);
    $nonaktif->forceFill(['status' => 'nonaktif'])->save();

    fakeGoogleToken();
    fakeSocialite();

    $this->postJson('/api/auth/google/mobile', ['id_token' => 'opaque-token'])
        ->assertStatus(403);

    expect(User::count())->toBe(1);
});

test('menerbitkan token untuk karyawan aktif yang terdaftar', function () {
    $user = User::create([
        'name' => 'Karyawan Aktif',
        'email' => 'karyawan@example.com',
        'password' => 'secret',
    ]);

    fakeGoogleToken();
    fakeSocialite();

    $response = $this->postJson('/api/auth/google/mobile', ['id_token' => 'opaque-token'])
        ->assertOk()
        ->json();

    expect($response['data']['token'])->toBeString()
        ->and($user->fresh()->google_id)->toBe('google-sub-1');
});
