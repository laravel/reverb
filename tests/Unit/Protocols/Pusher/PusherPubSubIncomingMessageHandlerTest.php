<?php

use JMac\Testing\Double;
use Laravel\Reverb\Contracts\ApplicationProvider;
use Laravel\Reverb\Protocols\Pusher\MetricType;
use Laravel\Reverb\Protocols\Pusher\PendingMetric;
use Laravel\Reverb\Protocols\Pusher\PusherPubSubIncomingMessageHandler;
use Laravel\Reverb\Servers\Reverb\Contracts\PubSubProvider;

use function React\Promise\resolve;

it('responds to metrics without a top-level application', function (MetricType $type) {
    $app = app(ApplicationProvider::class)->findByKey('reverb-key');
    $metric = new PendingMetric('test', $app, $type, ['channel' => 'presence-test']);

    $pubSub = Double::for(PubSubProvider::class);
    $pubSub->expects('publish')->with(['type' => 'test', 'payload' => []])->resolves(fn () => resolve(1));
    app()->instance(PubSubProvider::class, $pubSub);

    (new PusherPubSubIncomingMessageHandler)->handle(json_encode([
        'type' => 'metrics',
        'payload' => serialize($metric),
    ]));
})->with(MetricType::cases());

it('delivers a metric reply without a top-level application to its listener', function () {
    $handler = new PusherPubSubIncomingMessageHandler;
    $reply = ['type' => 'metric-key', 'payload' => ['occupied' => true]];
    $received = [];

    $handler->listen('metric-key', function ($event) use (&$received) {
        $received[] = $event;
    });

    $handler->handle(json_encode($reply));

    expect($received)->toBe([$reply]);
});
