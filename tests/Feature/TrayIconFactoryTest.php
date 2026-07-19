<?php

use App\Support\Tray;
use App\Support\TrayIconFactory;

test('idle state uses the template cloud', function () {
    expect(TrayIconFactory::pathFor(Tray::STATE_IDLE, null))
        ->toBe(public_path('IconTemplate.png'));
});

test('deploying state renders a pill with the label baked in', function () {
    $path = TrayIconFactory::pathFor(Tray::STATE_DEPLOYING, 'Deploying');

    if ($path === Tray::iconPath(Tray::STATE_DEPLOYING)) {
        $this->markTestSkipped('No system TTF font available for pill rendering.');
    }

    expect(is_file($path))->toBeTrue()
        ->and(is_file(preg_replace('/\.png$/', '@2x.png', $path)))->toBeTrue();

    [$width, $height] = getimagesize($path);

    expect($height)->toBe(22)
        ->and($width)->toBeGreaterThan(40);

    [$width2x, $height2x] = getimagesize(preg_replace('/\.png$/', '@2x.png', $path));

    expect($height2x)->toBe(44)
        ->and($width2x)->toBeGreaterThan(80);
});

test('pill renders are cached by state and label', function () {
    $first = TrayIconFactory::pathFor(Tray::STATE_FAILED, 'Failed');
    $second = TrayIconFactory::pathFor(Tray::STATE_FAILED, 'Failed');
    $other = TrayIconFactory::pathFor(Tray::STATE_DEPLOYING, '2 deploying');

    expect($first)->toBe($second)
        ->and($other)->not->toBe($first);
});
