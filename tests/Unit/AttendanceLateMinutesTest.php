<?php

use Carbon\Carbon;

test('late minutes count actual minutes after scheduled start', function () {
    $scheduled = Carbon::createFromFormat('Y-m-d H:i', '2026-11-16 08:00');
    $checkIn = Carbon::createFromFormat('Y-m-d H:i', '2026-11-16 08:02');

    expect((int) $scheduled->diffInMinutes($checkIn))->toBe(2);
});

test('on-time check-in is not later than scheduled start', function () {
    $scheduled = Carbon::createFromFormat('Y-m-d H:i', '2026-11-16 08:00');
    $checkIn = Carbon::createFromFormat('Y-m-d H:i', '2026-11-16 08:00');

    expect($checkIn->gt($scheduled))->toBeFalse();
});

test('schedule timestamp yields clock time before constructing scheduled datetime', function () {
    $startTime = Carbon::parse('2026-11-23T00:30:00.000000Z')->format('H:i');
    $scheduled = Carbon::createFromFormat('Y-m-d H:i', '2026-11-23 ' . $startTime);

    expect($startTime)->toBe('00:30')
        ->and($scheduled->format('Y-m-d H:i'))->toBe('2026-11-23 00:30');
});
