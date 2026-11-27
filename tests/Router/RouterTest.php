<?php

declare(strict_types=1);

namespace Canyon\Tests\Router;

use Canyon\Core\Router;
use PHPUnit\Framework\TestCase;

/**
 * Regression tests for the Router: registration, parameterized matching and
 * dispatch of a plain-path route plus a /{param} route.
 *
 * Contract used below (verified against the real class on disk):
 *   - Router::get/post/put/delete/patch/options/any/add()        : register
 *   - Router::getRouteByName($name)                              : public lookup
 *   - Router::dispatch()                                         : public dispatch
 *   - Router::$routes / $groupMiddleware / $groupPrefix / $groupDepth : protected
 *     static state, reset through Reflection (setAccessible, NOT chained).
 */
final class RouterTest extends TestCase
{
    private function resetRoutes(): void
    {
        $reflection = new \ReflectionClass(Router::class);

        $routes = $reflection->getProperty('routes');
        $routes->setAccessible(true);
        $routes->setValue(null, []);

        $groupMiddleware = $reflection->getProperty('groupMiddleware');
        $groupMiddleware->setAccessible(true);
        $groupMiddleware->setValue(null, []);

        $groupPrefix = $reflection->getProperty('groupPrefix');
        $groupPrefix->setAccessible(true);
        $groupPrefix->setValue(null, '');

        $groupDepth = $reflection->getProperty('groupDepth');
        $groupDepth->setAccessible(true);
        $groupDepth->setValue(null, 0);
    }

    public function testRouteRegistrationAndLookupByName(): void
    {
        $this->resetRoutes();

        Router::get('/about', function () {
            return 'about';
        }, 'about');

        $route = Router::getRouteByName('about');

        $this->assertNotNull($route);
        $this->assertSame('/about', $route['uri']);
        $this->assertSame('GET', $route['method']);
        $this->assertSame('about', $route['name']);
    }

    public function testParameterizedRouteMatchesAndCaptures(): void
    {
        $this->resetRoutes();

        Router::get('/user/{id}', function (string $id) {
            return 'user-' . $id;
        }, 'user.show');

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/user/42';

        $this->assertSame('user-42', Router::dispatch());
    }

    public function testDispatchHandlesPlainPathRoute(): void
    {
        $this->resetRoutes();

        Router::get('/', function () {
            return 'home-page';
        });

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';

        $this->assertSame('home-page', Router::dispatch());
    }

    public function testDispatchHandlesParameterizedRoute(): void
    {
        $this->resetRoutes();

        Router::get('/post/{slug}', function (string $slug) {
            return 'post-' . $slug;
        });

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/post/hello-world';

        $this->assertSame('post-hello-world', Router::dispatch());
    }

    public function testDispatchRejectsUnknownMethod(): void
    {
        $this->resetRoutes();

        Router::get('/x', function () {
            return 'x';
        });

        $_SERVER['REQUEST_METHOD'] = 'PURGE';
        $_SERVER['REQUEST_URI'] = '/x';

        // Method not in the allow-list -> 405, dispatch returns null.
        $this->assertNull(Router::dispatch());
    }
}
