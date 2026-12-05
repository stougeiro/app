<?php declare(strict_types=1);

use Sourcerer\Http\Kernel;
use Tests\Fixtures\FakeRequest;

beforeEach(function () {
    $this->kernel = Kernel::create();
});

test('hello world module renders its view', function () {
    $response = $this->kernel->handle(new FakeRequest('GET', 'http://localhost/'));

    expect($response->getStatus())->toBe(200)
        ->and($response->getBody())->toContain('Hello World');
});

test('hello world module answers options', function () {
    $response = $this->kernel->handle(new FakeRequest('OPTIONS', 'http://localhost/'));

    expect($response->getStatus())->toBe(204)
        ->and($response->getHeader('Allow'))->toBe('GET, OPTIONS');
});

test('unknown route returns 404', function () {
    $response = $this->kernel->handle(new FakeRequest('GET', 'http://localhost/missing'));

    expect($response->getStatus())->toBe(404);
});

test('hello world route configuration maps the root to its controller', function () {
    $routes = require dirname(__DIR__, 2) . '/application/module/HelloWorld/Config/routes.php';

    expect($routes)->toHaveKey('/')
        ->and($routes['/'])->toBe(\App\HelloWorld\Controller\HelloWorldController::class);
});
