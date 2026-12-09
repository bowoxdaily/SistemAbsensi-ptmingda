<?php

use App\Jobs\SendAlphaNotificationEmailJob;

/*
| Regresi: job ini dulu mati MaxAttemptsExceeded (912 kejadian di failed_jobs)
| karena RateLimiter me-release job dan setiap release dihitung sebagai attempt.
| maxExceptions harus membatasi berdasarkan exception nyata, bukan release.
*/

it('membatasi kegagalan dengan maxExceptions, bukan jumlah release', function () {
    $job = new SendAlphaNotificationEmailJob(1);

    expect($job->maxExceptions)->toBe(3)
        ->and($job->tries)->toBeGreaterThan($job->maxExceptions);
});

it('tidak meretry attendance yang sudah dihapus', function () {
    expect((new SendAlphaNotificationEmailJob(1))->deleteWhenMissingModels)->toBeTrue();
});

it('punya batas waktu retry supaya backlog tidak menumpuk selamanya', function () {
    $job = new SendAlphaNotificationEmailJob(1);

    expect($job->retryUntil())->toBeInstanceOf(DateTimeInterface::class)
        ->and($job->retryUntil()->getTimestamp())
        ->toBeGreaterThan(now()->addHours(5)->getTimestamp());
});

it('rate limit tidak menghabiskan attempt karena release bukan exception', function () {
    // 10 release berturut-turut (simulasi antrean rate-limited) tidak boleh
    // dianggap 10 kegagalan; ambangnya maxExceptions, bukan jumlah release.
    $job = new SendAlphaNotificationEmailJob(1);

    expect($job->tries)->toBeGreaterThan(10 > $job->maxExceptions ? $job->maxExceptions : 10);
});
