<?php declare(strict_types=1);

use Sourcerer\Http\Kernel;
use Tests\Fixtures\FakeRequest;
use Tests\Support\ContainerReset;
use Tests\Support\PerformanceHelper;

test('cold application request stays under budget', function () {
    $result = PerformanceHelper::benchmark(function (): void {
        ContainerReset::reset();

        $kernel = Kernel::create();
        $kernel->handle(new FakeRequest('GET', 'http://localhost/'));
        $kernel->terminate();
    }, 5, 1);

    expect($result['time'])->toBeLessThan(2.0);
});

test('warm application dispatch stays under budget', function () {
    $kernel = Kernel::create();
    $request = new FakeRequest('GET', 'http://localhost/');
    $kernel->handle($request);

    $result = PerformanceHelper::benchmark(
        fn () => $kernel->handle($request),
        100,
        10,
    );

    expect($result['time'])->toBeLessThan(2.0);
});
