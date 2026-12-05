<?php

use JMac\Testing\Double;
use Laravel\Reverb\Protocols\Pusher\Contracts\ChannelConnectionManager;
use Laravel\Reverb\Protocols\Pusher\Contracts\ChannelManager;
use Laravel\Reverb\Tests\FakeConnection;

beforeEach(function () {
    $this->connection = new FakeConnection;
    $this->channelManager = $this->app->make(ChannelManager::class)
        ->for($this->connection->app());
    $this->channel = $this->channelManager->findOrCreate('test-channel-0');
});

it('can subscribe to a channel', function () {
    collect(factory(5))
        ->each(fn ($connection) => $this->channel->subscribe($connection->connection()));

    expect($this->channel->connections())->toHaveCount(5);
});

it('can unsubscribe from a channel', function () {
    $connections = collect(factory(5))
        ->each(fn ($connection) => $this->channel->subscribe($connection->connection()));

    $this->channel->unsubscribe($connections->first()->connection());

    expect($this->channel->connections())->toHaveCount(4);
});

it('can get all channels', function () {
    $channels = collect(['test-channel-1', 'test-channel-2', 'test-channel-3']);

    $channels->each(fn ($channel) => $this->channelManager->findOrCreate($channel)->subscribe($this->connection));

    foreach ($this->channelManager->all() as $index => $channel) {
        expect($channel->name())->toBe($index);
    }

    expect($this->channelManager->all())->toHaveCount(4);
});

it('can determine whether a channel exists', function () {
    $this->channelManager->findOrCreate('test-channel-1');

    expect($this->channelManager->exists('test-channel-1'))->toBeTrue();
    expect($this->channelManager->exists('test-channel-2'))->toBeFalse();
});

it('can get all connections subscribed to a channel', function () {
    $connections = collect(factory(5))
        ->each(fn ($connection) => $this->channel->subscribe($connection->connection()));

    $connections->each(fn ($connection) => expect($connection->id())
        ->toBeIn(array_keys($this->channel->connections())));
});

it('can unsubscribe a connection from all channels', function () {
    $channels = collect(['test-channel-0', 'test-channel-1', 'test-channel-2']);

    $channels->each(fn ($channel) => $this->channelManager->findOrCreate($channel)->subscribe($this->connection));

    collect($this->channelManager->all())->each(fn ($channel) => expect($channel->connections())->toHaveCount(1));

    $this->channelManager->unsubscribeFromAll($this->connection);

    collect($this->channelManager->all())->each(fn ($channel) => expect($channel->connections())->toHaveCount(0));
});

it('only unsubscribes a connection from the channels it is subscribed to', function () {
    $subscribed = Double::for(ChannelConnectionManager::class);
    $unrelated = Double::for(ChannelConnectionManager::class);

    $channelConnectionManager = Double::for(ChannelConnectionManager::class);
    $channelConnectionManager->allows('for')->with('test-channel-1')->returns($subscribed);
    $channelConnectionManager->allows('for')->with('test-channel-2')->returns($unrelated);
    $this->app->instance(ChannelConnectionManager::class, $channelConnectionManager);

    $this->channelManager->findOrCreate('test-channel-1')->subscribe($this->connection);
    $this->channelManager->findOrCreate('test-channel-2')->subscribe(new FakeConnection);

    $subscribed->expects('remove')->with($this->connection);
    $unrelated->expects('remove')->never();

    $this->channelManager->unsubscribeFromAll($this->connection);
});

it('lists the names of the channels a connection is subscribed to', function () {
    $this->channelManager->findOrCreate('5')->subscribe($this->connection);
    $this->channelManager->findOrCreate('test-channel-1')->subscribe($this->connection);

    expect($this->connection->channels())->toBe(['5', 'test-channel-1']);
});

it('can get the data for a connection subscribed to a channel', function () {
    collect(factory(5))->each(fn ($connection) => $this->channel->subscribe(
        $connection->connection(),
        data: json_encode(['name' => 'Joe'])
    ));

    collect($this->channel->connections())->each(function ($connection) {
        expect($connection->data())->toBe(['name' => 'Joe']);
    });
});

it('can find a connection by socket id without flattening every channel', function () {
    $connections = collect(factory(3));

    $channelOne = $this->channelManager->findOrCreate('test-channel-0');
    $channelTwo = $this->channelManager->findOrCreate('test-channel-1');

    $connections->each(function ($connection) use ($channelOne, $channelTwo) {
        $channelOne->subscribe($connection->connection());
        $channelTwo->subscribe($connection->connection());
    });

    $target = $connections->first()->connection();

    $found = $this->channelManager->findConnection($target->id());

    expect($found)->not->toBeNull();
    expect($found->id())->toBe($target->id());
});

it('returns null from findConnection when the socket id is unknown', function () {
    expect($this->channelManager->findConnection('does-not-exist'))->toBeNull();
});

it('can get all connections for all channels', function () {
    $connections = factory(12);

    $channelOne = $this->channelManager->findOrCreate('test-channel-0');
    $channelTwo = $this->channelManager->findOrCreate('test-channel-1');
    $channelThree = $this->channelManager->findOrCreate('test-channel-2');

    $connections = collect($connections)->split(3);

    $connections->first()->each(function ($connection) use ($channelOne, $channelTwo, $channelThree) {
        $channelOne->subscribe($connection->connection());
        $channelTwo->subscribe($connection->connection());
        $channelThree->subscribe($connection->connection());
    });

    $connections->get(1)->each(function ($connection) use ($channelTwo, $channelThree) {
        $channelTwo->subscribe($connection->connection());

        $channelThree->subscribe($connection->connection());
    });

    $connections->last()->each(function ($connection) use ($channelThree) {
        $channelThree->subscribe($connection->connection());
    });

    expect($channelOne->connections())->toHaveCount(4);
    expect($channelTwo->connections())->toHaveCount(8);
    expect($channelThree->connections())->toHaveCount(12);
});

it('prefers a connection which knows its subscriber over an anonymous one', function () {
    $anonymous = $this->channelManager->findOrCreate('anonymous-channel');
    $identified = $this->channelManager->findOrCreate('identified-channel');

    // The anonymous channel is created and subscribed to first, so it is the
    // one a merge keyed on the connection identifier would otherwise keep.
    $anonymous->subscribe($this->connection);
    $identified->subscribe($this->connection, data: json_encode(['user_id' => '1']));

    $connections = $this->channelManager->connections();

    expect($connections)->toHaveCount(1)
        ->and($connections[$this->connection->id()]->data('user_id'))->toBe('1');
});

it('keeps the subscriber when the identified channel is subscribed to first', function () {
    $identified = $this->channelManager->findOrCreate('identified-channel');
    $anonymous = $this->channelManager->findOrCreate('anonymous-channel');

    $identified->subscribe($this->connection, data: json_encode(['user_id' => '1']));
    $anonymous->subscribe($this->connection);

    $connections = $this->channelManager->connections();

    expect($connections)->toHaveCount(1)
        ->and($connections[$this->connection->id()]->data('user_id'))->toBe('1');
});
