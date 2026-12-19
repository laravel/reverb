<?php

namespace Laravel\Reverb\Tests\Specification;

use Laravel\Reverb\Servers\Reverb\Connection;
use Laravel\Reverb\Servers\Reverb\Factory;
use Laravel\Reverb\Servers\Reverb\Http\Route;
use Laravel\Reverb\Servers\Reverb\Http\Router;
use Psr\Http\Message\RequestInterface;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;

require __DIR__.'/../../vendor/autoload.php';

class SpecificationServerFactory extends Factory
{
    public static function makePusherRouter(string $path): Router
    {
        return new Router(new UrlMatcher(routes(), new RequestContext));
    }
}

$server = SpecificationServerFactory::make(host: '0.0.0.0', port: '8080');

echo "Server running at 0.0.0.0:8080\n";

$server->start();

function routes()
{
    $routes = new RouteCollection;
    $routes->add(
        'sockets',
        Route::get('/', function (RequestInterface $request, Connection $connection) {
            $connection->onMessage(function ($message) use ($connection) {
                $connection->send($message);
            });
            $connection->openBuffer();
        })
    );

    return $routes;
}
