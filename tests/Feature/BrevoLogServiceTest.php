<?php

use App\Models\EmailSmtpSetting;
use App\Services\BrevoLogService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

it('sends the decrypted Brevo API key and reports authentication failures clearly', function () {
    Schema::create('email_smtp_settings', function (Blueprint $table) {
        $table->id();
        $table->string('context');
        $table->text('brevo_api_key')->nullable();
        $table->timestamps();
    });

    EmailSmtpSetting::create([
        'context' => 'notifications',
        'brevo_api_key' => 'test-api-key',
    ]);

    Http::fake(['api.brevo.com/*' => Http::response([], 401)]);

    $result = app(BrevoLogService::class)->fetchEvents();

    Http::assertSent(fn ($request) =>
        $request->url() === 'https://api.brevo.com/v3/smtp/statistics/events?limit=50&offset=0'
        && $request->hasHeader('api-key', 'test-api-key')
    );
    expect($result['success'])->toBeFalse()
        ->and($result['error'])->toContain('API key yang tersimpan tidak diterima');

    Schema::drop('email_smtp_settings');
});

it('sends Brevo bounce event names in lowercase', function () {
    Schema::create('email_smtp_settings', function (Blueprint $table) {
        $table->id();
        $table->string('context');
        $table->text('brevo_api_key')->nullable();
        $table->timestamps();
    });

    EmailSmtpSetting::create(['context' => 'notifications', 'brevo_api_key' => 'test-api-key']);
    Http::fake(['api.brevo.com/*' => Http::response(['events' => []], 200)]);

    foreach (['hardbounce', 'softbounce'] as $event) {
        app(BrevoLogService::class)->fetchEvents(['event' => $event]);
        Http::assertSent(fn ($request) => $request['event'] === $event);
    }

    Schema::drop('email_smtp_settings');
});

it('returns Brevo validation details for rejected filters', function () {
    Schema::create('email_smtp_settings', function (Blueprint $table) {
        $table->id();
        $table->string('context');
        $table->text('brevo_api_key')->nullable();
        $table->timestamps();
    });

    EmailSmtpSetting::create(['context' => 'notifications', 'brevo_api_key' => 'test-api-key']);
    Http::fake(['api.brevo.com/*' => Http::response(['message' => 'Invalid event value'], 400)]);

    $result = app(BrevoLogService::class)->fetchEvents(['event' => 'bad-filter']);

    expect($result['success'])->toBeFalse()
        ->and($result['error'])->toContain('Invalid event value');

    Schema::drop('email_smtp_settings');
});
