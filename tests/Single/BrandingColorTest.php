<?php

use App\Models\BrandingSetting;

it('treats the default surface colours as not chosen', function (?string $stored, ?string $expected) {
    expect((new BrandingSetting(['sidebar_color' => $stored]))->surfaceColor())->toBe($expected);
})->with([
    'nothing stored' => [null, null],
    'the default' => ['#19382e', null],
    'the former default' => ['#25292F', null],
    'an own colour' => ['#112233', '#112233'],
]);
