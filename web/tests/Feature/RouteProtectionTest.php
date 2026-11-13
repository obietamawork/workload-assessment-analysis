<?php

namespace Tests\Feature;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteProtectionTest extends TestCase
{
    /** Route publik yang disengaja. Menambah route publik baru berarti mengubah daftar ini dengan sadar. */
    private const PUBLIC_ROUTES = [
        'GET|HEAD login',
        'POST login',
        'GET|HEAD up',
        'POST api/v1/login',
    ];

    public function test_every_route_requires_login_except_the_allowlist(): void
    {
        $this->assertSame([], $this->unprotectedRoutes(), 'Route tanpa login: '.implode(', ', $this->unprotectedRoutes()));
    }

    public function test_allowlist_matches_the_real_public_routes_exactly(): void
    {
        $public = $this->publicRoutes();
        $expected = self::PUBLIC_ROUTES;
        sort($public);
        sort($expected);

        $this->assertSame($expected, $public);
    }

    public function test_checker_catches_a_new_unprotected_route(): void
    {
        Route::get('/sementara-tanpa-login', fn () => 'bocor');

        $this->assertContains('GET|HEAD sementara-tanpa-login', $this->unprotectedRoutes());
    }

    /** @return list<string> */
    private function publicRoutes(): array
    {
        $public = [];
        foreach (Route::getRoutes() as $route) {
            $protected = collect($route->gatherMiddleware())->contains(
                fn ($m) => $m === 'auth' || str_starts_with((string) $m, 'auth:') || $m === Authenticate::class
            );
            if (! $protected) {
                $public[] = implode('|', $route->methods()).' '.$route->uri();
            }
        }

        return $public;
    }

    /** @return list<string> */
    private function unprotectedRoutes(): array
    {
        return array_values(array_diff($this->publicRoutes(), self::PUBLIC_ROUTES));
    }
}
