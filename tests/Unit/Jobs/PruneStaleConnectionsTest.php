<?php

use Illuminate\Support\Facades\Event;
use JMac\Testing\Double;
use Laravel\Reverb\Events\ConnectionPruned;
use Laravel\Reverb\Jobs\PruneStaleConnections;
use Laravel\Reverb\Protocols\Pusher\Channels\ChannelBroker;
use Laravel\Reverb\Protocols\Pusher\Channels\ChannelConnection;
use Laravel\Reverb\Protocols\Pusher\ConnectionRegistry;
use Laravel\Reverb\Protocols\Pusher\Contracts\ChannelConnectionManager;
use Laravel\Reverb\Protocols\Pusher\Contracts\ChannelManager;
use Laravel\Reverb\Tests\FakeConnection;

it('cleans up stale connections', function () {
    Event::fake([ConnectionPruned::class]);

    $channelManager = Double::for(ChannelManager::class);
    $channelManager->expects('for')->times(5)->returns($channelManager);
    $this->app->singleton(ChannelManager::class, fn () => $channelManager);

    $connections = factory(5, ['user_id' => 1]);
    $channel = ChannelBroker::create('test-channel');

    $channelManager->allows('find')->with('test-channel')->returns($channel);
    $channelManager->allows('unsubscribeFromAll');

    collect($connections)->each(function ($connection) use ($channel) {
        app(ConnectionRegistry::class)->add($connection->connection());
        $channel->subscribe($connection->connection(), null, json_encode($connection->data()));
        $connection->setLastSeenAt(time() - 60 * 10);
        $connection->setHasBeenPinged();
    });

    (new PruneStaleConnections)->handle($channelManager);

    collect($connections)->each(
        fn ($connection) => $channelManager->received('unsubscribeFromAll')->with($connection->connection())
    );

    expect(app(ConnectionRegistry::class)->for($connections[0]->app()))->toBeEmpty();

    Event::assertDispatchedTimes(ConnectionPruned::class, 5);
    Event::assertDispatched(ConnectionPruned::class, fn ($event) => $event->connection->data('user_id') === 1);
    Event::assertNotDispatched(ConnectionPruned::class, fn ($event) => $event->connection->data('user_id') !== 1);
});

it('only reads the channels a stale connection is subscribed to', function () {
    Event::fake([ConnectionPruned::class]);

    $connection = new FakeConnection;
    $connection->setLastSeenAt(time() - 60 * 10);
    $connection->setHasBeenPinged();
    app(ConnectionRegistry::class)->add($connection);

    $subscribed = Double::for(ChannelConnectionManager::class);
    $unrelated = Double::for(ChannelConnectionManager::class);

    $channelConnectionManager = Double::for(ChannelConnectionManager::class);
    $channelConnectionManager->allows('for')->with('test-channel-1')->returns($subscribed);
    $channelConnectionManager->allows('for')->with('test-channel-2')->returns($unrelated);
    $this->app->instance(ChannelConnectionManager::class, $channelConnectionManager);

    $channels = app(ChannelManager::class)->for($connection->app());
    $channels->findOrCreate('test-channel-1')->subscribe($connection);
    $channels->findOrCreate('test-channel-2')->subscribe(new FakeConnection);

    $subscribed->allows('find')->with($connection)->returns(new ChannelConnection($connection, ['user_id' => 1]));
    $unrelated->expects('all')->never();

    (new PruneStaleConnections)->handle(app(ChannelManager::class));

    Event::assertDispatched(ConnectionPruned::class, fn ($event) => $event->connection->data('user_id') === 1);
});

it('prefers the verified user over the user data of a public channel', function () {
    Event::fake([ConnectionPruned::class]);

    $connection = new FakeConnection;
    $connection->setLastSeenAt(time() - 60 * 10);
    $connection->setHasBeenPinged();
    app(ConnectionRegistry::class)->add($connection);

    $data = json_encode(['user_id' => 1]);

    $channels = app(ChannelManager::class)->for($connection->app());
    $channels->findOrCreate('test-channel')->subscribe($connection, null, json_encode(['user_id' => 2]));
    $channels->findOrCreate('presence-test-channel')->subscribe($connection, validAuth($connection->id(), 'presence-test-channel', $data), $data);

    (new PruneStaleConnections)->handle(app(ChannelManager::class));

    Event::assertDispatched(ConnectionPruned::class, fn ($event) => $event->connection->data('user_id') === 1);
});
