<?php

use Illuminate\Support\Arr;
use Laravel\Reverb\Contracts\ApplicationProvider;
use Laravel\Reverb\Jobs\PingInactiveConnections;
use Laravel\Reverb\Jobs\PruneStaleConnections;
use Laravel\Reverb\Protocols\Pusher\ConnectionRegistry;
use Laravel\Reverb\Tests\ReverbTestCase;
use Ratchet\RFC6455\Messaging\Frame;
use React\Http\Browser;
use React\Http\Message\ResponseException;
use React\Promise\Deferred;

use function Ratchet\Client\connect as wsConnect;
use function React\Async\await;
use function React\Async\delay;
use function React\Promise\Timer\timeout;

uses(ReverbTestCase::class);

it('can handle connections to different applications', function () {
    connect(key: 'reverb-key-2');
    connect(key: 'reverb-key-3', headers: ['Origin' => 'http://laravel.com']);
});

it('can subscribe to a channel', function () {
    $response = subscribe('test-channel');

    expect(channels()->find('test-channel')->connections())->toHaveCount(1);
    expect($response)->toBe('{"event":"pusher_internal:subscription_succeeded","data":"{}","channel":"test-channel"}');
});

it('can subscribe to a private channel', function () {
    $response = subscribe('private-test-channel');

    expect($response)->toBe('{"event":"pusher_internal:subscription_succeeded","data":"{}","channel":"private-test-channel"}');
});

it('can subscribe to a presence channel', function () {
    $data = ['user_id' => 1, 'user_info' => ['name' => 'Test User']];
    $response = subscribe('presence-test-channel', data: $data);

    expect($response)->toContain('pusher_internal:subscription_succeeded');
    expect($response)->toContain('"hash\":{\"1\":{\"name\":\"Test User\"}}');
});

it('can subscribe to a cache channel', function () {
    $response = subscribe('cache-test-channel');

    expect($response)->toBe('{"event":"pusher_internal:subscription_succeeded","data":"{}","channel":"cache-test-channel"}');
});

it('can subscribe to a private cache channel', function () {
    $response = subscribe('private-cache-test-channel');

    expect($response)->toBe('{"event":"pusher_internal:subscription_succeeded","data":"{}","channel":"private-cache-test-channel"}');
});

it('can subscribe to a presence cache channel', function () {
    $data = ['user_id' => 1, 'user_info' => ['name' => 'Test User']];
    $response = subscribe('presence-cache-test-channel', data: $data);

    expect($response)->toContain('pusher_internal:subscription_succeeded');
    expect($response)->toContain('"hash\":{\"1\":{\"name\":\"Test User\"}}');
});

it('can notify other subscribers of a presence channel when a new member joins', function () {
    $connectionOne = connect();
    $data = ['user_id' => 1, 'user_info' => ['name' => 'Test User 1']];
    subscribe('presence-test-channel', data: $data, connection: $connectionOne);

    $connectionTwo = connect();
    $data = ['user_id' => 2, 'user_info' => ['name' => 'Test User 2']];
    subscribe('presence-test-channel', data: $data, connection: $connectionTwo);

    $data = ['user_id' => 3, 'user_info' => ['name' => 'Test User 3']];
    subscribe('presence-test-channel', data: $data);

    $connectionOne->assertReceived('{"event":"pusher_internal:member_added","data":"{\"user_id\":2,\"user_info\":{\"name\":\"Test User 2\"}}","channel":"presence-test-channel"}');
    $connectionTwo->assertReceived('{"event":"pusher_internal:member_added","data":"{\"user_id\":3,\"user_info\":{\"name\":\"Test User 3\"}}","channel":"presence-test-channel"}');
});

it('can notify other subscribers of a presence channel when a member leaves', function () {
    $connectionOne = connect();
    $data = ['user_id' => 1, 'user_info' => ['name' => 'Test User 1']];
    subscribe('presence-test-channel', data: $data, connection: $connectionOne);

    $connectionTwo = connect();
    $data = ['user_id' => 2, 'user_info' => ['name' => 'Test User 2']];
    subscribe('presence-test-channel', data: $data, connection: $connectionTwo);

    $connectionThree = connect();
    $data = ['user_id' => 3, 'user_info' => ['name' => 'Test User 3']];
    subscribe('presence-test-channel', data: $data, connection: $connectionThree);

    $connectionOne->assertReceived('{"event":"pusher_internal:member_added","data":"{\"user_id\":2,\"user_info\":{\"name\":\"Test User 2\"}}","channel":"presence-test-channel"}');
    $connectionTwo->assertReceived('{"event":"pusher_internal:member_added","data":"{\"user_id\":3,\"user_info\":{\"name\":\"Test User 3\"}}","channel":"presence-test-channel"}');

    disconnect($connectionThree);

    $connectionOne->assertReceived('{"event":"pusher_internal:member_removed","data":"{\"user_id\":3}","channel":"presence-test-channel"}');
    $connectionTwo->assertReceived('{"event":"pusher_internal:member_removed","data":"{\"user_id\":3}","channel":"presence-test-channel"}');
});

it('can receive a cached message when joining a cache channel', function () {
    $connection = connect();
    subscribe('cache-test-channel');

    $this->triggerEvent(
        'cache-test-channel',
        'App\\Events\\TestEvent',
        ['foo' => 'bar']
    );

    subscribe('cache-test-channel', connection: $connection);

    $connection->assertReceived('{"event":"App\\\\Events\\\\TestEvent","data":"{\"foo\":\"bar\"}","channel":"cache-test-channel"}');
});

it('can receive a cached message when joining a private cache channel', function () {
    $connection = connect();
    subscribe('private-cache-test-channel');

    $this->triggerEvent(
        'private-cache-test-channel',
        'App\\Events\\TestEvent',
        ['foo' => 'bar']
    );

    subscribe('private-cache-test-channel', connection: $connection);

    $connection->assertReceived('{"event":"App\\\\Events\\\\TestEvent","data":"{\"foo\":\"bar\"}","channel":"private-cache-test-channel"}');
});

it('can receive a cached message when joining a presence cache channel', function () {
    $connection = connect();
    subscribe('presence-cache-test-channel');

    $this->triggerEvent(
        'presence-cache-test-channel',
        'App\\Events\\TestEvent',
        ['foo' => 'bar']
    );

    subscribe('presence-cache-test-channel', connection: $connection);

    $connection->assertReceived('{"event":"App\\\\Events\\\\TestEvent","data":"{\"foo\":\"bar\"}","channel":"presence-cache-test-channel"}');
});

it('can receive a cache missed message when joining a cache channel with an empty cache', function () {
    $connection = connect();
    subscribe('cache-test-channel', connection: $connection);

    $connection->assertReceived('{"event":"pusher:cache_miss","channel":"cache-test-channel"}');
});

it('can receive a cache missed message when joining a private cache channel with an empty cache', function () {
    $connection = connect();
    subscribe('private-cache-test-channel', connection: $connection);

    $connection->assertReceived('{"event":"pusher:cache_miss","channel":"private-cache-test-channel"}');
});

it('can receive a cache missed message when joining a presence cache channel with an empty cache', function () {
    $connection = connect();
    subscribe('presence-cache-test-channel', connection: $connection);

    $connection->assertReceived('{"event":"pusher:cache_miss","channel":"presence-cache-test-channel"}');
});

it('can receive a message broadcast from the server', function () {
    $connectionOne = connect();
    subscribe('test-channel', connection: $connectionOne);

    $connectionTwo = connect();
    subscribe('test-channel', connection: $connectionTwo);

    $connectionThree = connect();
    subscribe('test-channel', connection: $connectionThree);

    $this->triggerEvent(
        'test-channel',
        'App\\Events\\TestEvent',
        ['foo' => 'bar']
    );

    $connectionOne->assertReceived('{"event":"App\\\\Events\\\\TestEvent","data":"{\"foo\":\"bar\"}","channel":"test-channel"}');
    $connectionTwo->assertReceived('{"event":"App\\\\Events\\\\TestEvent","data":"{\"foo\":\"bar\"}","channel":"test-channel"}');
    $connectionThree->assertReceived('{"event":"App\\\\Events\\\\TestEvent","data":"{\"foo\":\"bar\"}","channel":"test-channel"}');
});

it('can handle an event', function () {
    $connection = connect();
    subscribe('presence-test-channel', connection: $connection, data: ['user_id' => 1, 'user_info' => ['name' => 'Test User 1']]);

    $this->triggerEvent(
        'presence-test-channel',
        'App\\Events\\TestEvent',
        ['foo' => 'bar']
    );

    $connection->assertReceived('{"event":"App\\\\Events\\\\TestEvent","data":"{\"foo\":\"bar\"}","channel":"presence-test-channel"}');
});

it('can respond to a ping', function () {
    $connection = connect();

    send(['event' => 'pusher:ping'], $connection);

    $connection->assertReceived('{"event":"pusher:pong"}');
});

it('it can ping inactive subscribers', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);

    Arr::first(channels()->connections())->setLastSeenAt(time() - 60 * 10);

    (new PingInactiveConnections)->handle(channels());

    $connection->assertReceived('{"event":"pusher:ping"}');
});

it('it can disconnect inactive subscribers', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);

    expect(channels()->find('test-channel')->connections())->toHaveCount(1);

    Arr::first(channels()->connections())->setLastSeenAt(time() - 60 * 10);

    (new PingInactiveConnections)->handle(channels());

    (new PruneStaleConnections)->handle(channels());

    expect(channels()->find('test-channel'))->toBeNull();

    $connection->assertReceived('{"event":"pusher:ping"}');
    $connection->assertReceived('{"event":"pusher:error","data":"{\"code\":4201,\"message\":\"Pong reply not received in time\"}"}');
});

it('it can disconnect inactive connections without subscriptions', function () {
    $connection = connect();

    Arr::first(app(ConnectionRegistry::class)->for(app(ApplicationProvider::class)->findByKey('reverb-key')))->setLastSeenAt(time() - 60 * 10);

    (new PingInactiveConnections)->handle(channels());

    (new PruneStaleConnections)->handle(channels());

    $connection->assertReceived('{"event":"pusher:ping"}');
    $connection->assertReceived('{"event":"pusher:error","data":"{\\"code\\":4201,\\"message\\":\\"Pong reply not received in time\\"}"}');
});

it('can handle a client whisper', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);

    $newConnection = connect();
    subscribe('test-channel', connection: $newConnection);

    $connection->send(
        json_encode([
            'event' => 'client-start-typing',
            'channel' => 'test-channel',
            'data' => [
                'id' => 123,
                'name' => 'Joe Dixon',
            ],
        ])
    );

    $newConnection->assertReceived('{"event":"client-start-typing","channel":"test-channel","data":{"id":123,"name":"Joe Dixon"}}');
});

it('can handle a client whisper when another application has active connections', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);

    $newConnection = connect();
    subscribe('test-channel', connection: $newConnection);

    subscribe('test-channel', connection: connect(key: 'reverb-key-2'));

    $connection->send(
        json_encode([
            'event' => 'client-start-typing',
            'channel' => 'test-channel',
            'data' => [
                'id' => 123,
                'name' => 'Joe Dixon',
            ],
        ])
    );

    $newConnection->assertReceived('{"event":"client-start-typing","channel":"test-channel","data":{"id":123,"name":"Joe Dixon"}}');
});

it('can subscribe a connection to multiple channels', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);
    subscribe('test-channel-2', connection: $connection);
    subscribe('private-test-channel-3', connection: $connection, data: ['foo' => 'bar']);
    subscribe('presence-test-channel-4', connection: $connection, data: ['user_id' => 1, 'user_info' => ['name' => 'Test User 1']]);

    expect(channels()->all())->toHaveCount(4);
    collect(channels()->all())->each(function ($channel) use ($connection) {
        expect($channel->connections())->toHaveCount(1);
        expect(collect($channel->connections())->map(fn ($conn) => $conn->id()))->toContain($connection->socketId());
    });
});

it('can subscribe multiple connections to multiple channels', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);
    subscribe('test-channel-2', connection: $connection);
    subscribe('private-test-channel-3', connection: $connection, data: ['foo' => 'bar']);
    subscribe('presence-test-channel-4', connection: $connection, data: ['user_id' => 1, 'user_info' => ['name' => 'Test User 1']]);

    $connection = connect();
    subscribe('test-channel', connection: $connection);
    subscribe('private-test-channel-3', connection: $connection, data: ['foo' => 'bar']);

    expect(channels()->all())->toHaveCount(4);

    expect(channels()->find('test-channel')->connections())->toHaveCount(2);
    expect(channels()->find('test-channel-2')->connections())->toHaveCount(1);
    expect(channels()->find('private-test-channel-3')->connections())->toHaveCount(2);
    expect(channels()->find('presence-test-channel-4')->connections())->toHaveCount(1);
});

it('fails to subscribe to a private channel with invalid auth signature', function () {
    $response = subscribe('private-test-channel', auth: 'invalid-signature');

    expect($response)->toBe('{"event":"pusher:error","data":"{\"code\":4009,\"message\":\"Connection is unauthorized\"}"}');
    expect(channels()->all())->toHaveCount(0);
});

it('fails to subscribe to a presence channel with invalid auth signature', function () {
    $response = subscribe('presence-test-channel', auth: 'invalid-signature');

    expect($response)->toBe('{"event":"pusher:error","data":"{\"code\":4009,\"message\":\"Connection is unauthorized\"}"}');
});

it('fails to subscribe to a private cache channel with invalid auth signature', function () {
    $response = subscribe('private-cache-test-channel', auth: 'invalid-signature');

    expect($response)->toBe('{"event":"pusher:error","data":"{\"code\":4009,\"message\":\"Connection is unauthorized\"}"}');
});

it('fails to subscribe to a presence cache channel with invalid auth signature', function () {
    $response = subscribe('presence-cache-test-channel', auth: 'invalid-signature');

    expect($response)->toBe('{"event":"pusher:error","data":"{\"code\":4009,\"message\":\"Connection is unauthorized\"}"}');
});

it('fails to connect when an invalid application is provided', function () {
    $promise = new Deferred;

    $connection = await(
        wsConnect('ws://0.0.0.0:8080/app/invalid-key')
    );

    $connection->on('message', function ($message) use ($promise) {
        $promise->resolve((string) $message);
    });

    expect(await($promise->promise()))
        ->toBe('{"event":"pusher:error","data":"{\"code\":4001,\"message\":\"Application does not exist\"}"}');
});

it('can publish and subscribe to a triggered event', function () {
    $this->usingRedis();

    $connection = connect();
    subscribe('presence-test-channel', connection: $connection, data: ['user_id' => 1, 'user_info' => ['name' => 'Test User 1']]);

    $this->triggerEvent(
        'presence-test-channel',
        'App\\Events\\TestEvent',
        ['foo' => 'bar']
    );

    $connection->assertReceived('{"event":"App\\\\Events\\\\TestEvent","data":"{\"foo\":\"bar\"}","channel":"presence-test-channel"}');
});

it('can publish and subscribe to a client whisper', function () {
    $this->usingRedis();

    $connection = connect();
    subscribe('test-channel', connection: $connection);

    $newConnection = connect();
    subscribe('test-channel', connection: $newConnection);

    $connection->send(
        json_encode([
            'event' => 'client-start-typing',
            'channel' => 'test-channel',
            'data' => [
                'id' => 123,
                'name' => 'Joe Dixon',
            ],
        ])
    );

    $newConnection->assertReceived('{"event":"client-start-typing","channel":"test-channel","data":{"id":123,"name":"Joe Dixon"}}');
});

it('can publish and subscribe to presence member events', function () {
    $this->usingRedis();

    $connection = connect();
    subscribe('presence-test-channel', connection: $connection, data: ['user_id' => 1, 'user_info' => ['name' => 'Test User 1']]);

    $newConnection = connect();
    subscribe('presence-test-channel', connection: $newConnection, data: ['user_id' => 2, 'user_info' => ['name' => 'Test User 2']]);

    $connection->assertReceived('{"event":"pusher_internal:member_added","data":"{\\"user_id\\":2,\\"user_info\\":{\\"name\\":\\"Test User 2\\"}}","channel":"presence-test-channel"}', 1);

    disconnect($newConnection);

    $connection->assertReceived('{"event":"pusher_internal:member_removed","data":"{\\"user_id\\":2}","channel":"presence-test-channel"}', 1);
});

it('includes existing members in subscription_succeeded when scaling', function () {
    $this->usingRedis();

    subscribe('presence-test-channel', data: ['user_id' => 1, 'user_info' => ['name' => 'Test User 1']]);

    $response = subscribe('presence-test-channel', data: ['user_id' => 2, 'user_info' => ['name' => 'Test User 2']]);

    expect($response)->toContain('pusher_internal:subscription_succeeded');
    expect($response)->toContain('"count\\":2');
    expect($response)->toContain('"ids\\":[1,2]');
    expect($response)->toContain('"hash\\":{\\"1\\":{\\"name\\":\\"Test User 1\\"},\\"2\\":{\\"name\\":\\"Test User 2\\"}}');
});

it('does not cache internal events on a presence cache channel when scaling', function () {
    $this->usingRedis();

    $connection = connect();
    subscribe('presence-cache-test-channel', connection: $connection, data: ['user_id' => 1, 'user_info' => ['name' => 'Test User 1']]);

    $newConnection = connect();
    subscribe('presence-cache-test-channel', connection: $newConnection, data: ['user_id' => 2, 'user_info' => ['name' => 'Test User 2']]);

    $connection->assertReceived('{"event":"pusher_internal:member_added","data":"{\\"user_id\\":2,\\"user_info\\":{\\"name\\":\\"Test User 2\\"}}","channel":"presence-cache-test-channel"}');

    expect(channels()->find('presence-cache-test-channel')->hasCachedPayload())->toBeFalse();
});

it('cannot connect from an invalid origin', function () {
    $connection = await(
        wsConnect('ws://0.0.0.0:8080/app/reverb-key-3')
    );

    $promise = new Deferred;
    $closed = new Deferred;

    $connection->on('message', function ($message) use ($promise) {
        $promise->resolve((string) $message);
    });

    $connection->on('close', fn () => $closed->resolve(true));

    $message = await($promise->promise());

    expect($message)->toBe('{"event":"pusher:error","data":"{\"code\":4009,\"message\":\"Origin not allowed\"}"}');
    expect(await(timeout($closed->promise(), 1)))->toBeTrue();
});

it('can connect from a valid origin', function () {
    $this->app['config']->set('reverb.apps.0.allowed_origins', ['0.0.0.0']);

    connect();
});

it('cannot connect when over the max connection limit', function (bool $subscribed) {
    $existing = connect(key: 'reverb-key-2');

    if ($subscribed) {
        subscribe('test-channel', connection: $existing);
    }

    $connection = await(wsConnect('ws://0.0.0.0:8080/app/reverb-key-2'));

    $promise = new Deferred;
    $closed = new Deferred;

    $connection->on('message', function ($message) use ($promise) {
        $promise->resolve((string) $message);
    });

    $connection->on('close', fn () => $closed->resolve(true));

    $message = await($promise->promise());

    expect($message)->toBe('{"event":"pusher:error","data":"{\"code\":4004,\"message\":\"Application is over connection quota\"}"}');
    expect(await(timeout($closed->promise(), 1)))->toBeTrue();
})->with(['subscribed' => true, 'unsubscribed' => false]);

it('frees connection quota when a connection closes', function () {
    disconnect(connect(key: 'reverb-key-2'));

    // Give the server a moment to handle the closed socket...
    delay(0.1);

    connect(key: 'reverb-key-2');
});

it('limits the size of messages', function () {
    $connection = connect(key: 'reverb-key-3', headers: ['Origin' => 'http://laravel.com']);
    send(['This message is waaaaaay longer than the 1 byte limit'], $connection);

    $connection->assertReceived('Maximum message size exceeded');
});

it('removes a channel when no subscribers remain', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);

    expect(channels()->all())->toHaveCount(1);

    unsubscribe('test-channel', $connection);

    $connection->await();

    expect(channels()->all())->toHaveCount(0);
});

it('limits the number of channels a connection can subscribe to', function () {
    $connection = connect(key: 'reverb-key-2');
    $app = app(ApplicationProvider::class)->findByKey('reverb-key-2');

    for ($i = 0; $i < 3; $i++) {
        subscribe("test-channel-{$i}", connection: $connection);
    }

    expect(subscribe('test-channel-3', connection: $connection))
        ->toBe('{"event":"pusher:subscription_error","data":"{\"type\":\"LimitReached\",\"error\":\"Connection is over channel quota\",\"status\":4300}","channel":"test-channel-3"}');
    expect(channels($app)->find('test-channel-3'))->toBeNull();

    expect(subscribe('test-channel-0', connection: $connection))->toContain('subscription_succeeded');

    $connection->send(json_encode(['event' => 'pusher:unsubscribe', 'data' => ['channel' => 'test-channel-0']]));

    expect(subscribe('test-channel-3', connection: $connection))->toContain('subscription_succeeded');
});

it('limits the length of channel names', function () {
    expect(subscribe(str_repeat('a', 164)))->toContain('subscription_succeeded');

    $name = str_repeat('b', 165);

    expect(subscribe($name))
        ->toBe('{"event":"pusher:subscription_error","data":"{\"type\":\"InvalidChannelName\",\"error\":\"Channel name is too long\",\"status\":4300}","channel":"'.$name.'"}');
    expect(channels()->find($name))->toBeNull();
});

it('fails to subscribe to private channel with no auth token', function () {
    $response = send([
        'event' => 'pusher:subscribe',
        'data' => [
            'channel' => 'private-test-channel',
            'auth' => null,
        ],
    ], connect());

    expect($response)->toBe('{"event":"pusher:error","data":"{\"code\":4009,\"message\":\"Connection is unauthorized\"}"}');
});

it('fails to subscribe to presence channel with no auth token', function () {
    $response = send([
        'event' => 'pusher:subscribe',
        'data' => [
            'channel' => 'presence-test-channel',
            'auth' => null,
        ],
    ], connect());

    expect($response)->toBe('{"event":"pusher:error","data":"{\"code\":4009,\"message\":\"Connection is unauthorized\"}"}');
});

it('rejects messages over the max allowed size', function () {
    $connection = connect();

    $response = send([
        'event' => 'pusher:subscribe',
        'data' => [
            'channel' => 'my-channel',
            'channel_data' => json_encode([str_repeat('a', 10_100)]),
        ],
    ], $connection);

    expect($response)->toBe('Maximum message size exceeded');
});

it('allows message within the max allowed size', function () {
    $connection = connect(key: 'reverb-key-2');

    $response = send([
        'event' => 'pusher:subscribe',
        'data' => [
            'channel' => 'my-channel',
            'channel_data' => json_encode([str_repeat('a', 20_000)]),
        ],
    ], $connection);

    expect($response)->toBe('{"event":"pusher_internal:subscription_succeeded","data":"{}","channel":"my-channel"}');
});

it('buffers large requests correctly', function () {
    $this->stopServer();
    $this->startServer(maxRequestSize: 200_000);
    $response = await($this->signedPostRequest('events', [
        'name' => 'NewEvent',
        'channel' => 'test-channel',
        'data' => json_encode([str_repeat('a', 150_000)]),
    ], appId: '654321', key: 'reverb-key-2', secret: 'reverb-secret-2'));

    expect($response->getStatusCode())->toBe(200);
    expect($response->getBody()->getContents())->toBe('{}');
});

it('server listens on a specific path', function () {
    $this->stopServer();
    $this->startServer(path: 'ws');
    $response = await($this->signedPostRequest('events', [
        'name' => 'NewEvent',
        'channel' => 'test-channel',
        'data' => json_encode(['data' => 'data']),
    ], pathPrefix: '/ws', appId: '654321', key: 'reverb-key-2', secret: 'reverb-secret-2'));

    expect($response->getStatusCode())->toBe(200);
    expect($response->getBody()->getContents())->toBe('{}');
});

it('returns an error when the path prefix is not included in the request', function () {
    $this->stopServer();
    $this->startServer(path: 'ws');
    await($this->signedPostRequest('events', [
        'name' => 'NewEvent',
        'channel' => 'test-channel',
        'data' => json_encode(['data' => 'data']),
    ], appId: '654321', key: 'reverb-key-2', secret: 'reverb-secret-2'));
})->throws(ResponseException::class, exceptionCode: 404);

it('subscription_succeeded event contains unique list of users', function () {
    $data = ['user_id' => 1, 'user_info' => ['name' => 'Test User']];
    subscribe('presence-test-channel', data: $data);
    $data = ['user_id' => 1, 'user_info' => ['name' => 'Test User']];
    $response = subscribe('presence-test-channel', data: $data);

    expect($response)->toContain('pusher_internal:subscription_succeeded');
    expect($response)->toContain('"count\":1');
    expect($response)->toContain('"ids\":[1]');
    expect($response)->toContain('"hash\":{\"1\":{\"name\":\"Test User\"}}');
});

it('can handle a ping control frame', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);
    $channels = channels();
    $managedConnection = Arr::first($channels->connections());
    $subscribedAt = $managedConnection->lastSeenAt();
    sleep(1);
    $connection->send(new Frame('', opcode: Frame::OP_PING));

    $connection->assertPonged();
    expect($managedConnection->lastSeenAt())->toBeGreaterThan($subscribedAt);
});

it('can handle a pong control frame', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);
    $channels = channels();
    $managedConnection = Arr::first($channels->connections());
    $subscribedAt = $managedConnection->lastSeenAt();
    sleep(1);
    $connection->send(new Frame('', opcode: Frame::OP_PONG));

    $connection->assertNotPinged();
    $connection->assertNotPonged();
    expect($managedConnection->lastSeenAt())->toBeGreaterThan($subscribedAt);
});

it('uses pusher control messages by default', function () {
    $connection = connect();
    subscribe('test-channel', connection: $connection);

    $channels = channels();
    Arr::first($channels->connections())->setLastSeenAt(time() - 60 * 10);

    (new PingInactiveConnections)->handle($channels);

    $connection->assertReceived('{"event":"pusher:ping"}');
    $connection->assertNotPinged();
});

it('uses control frames when the client prefers', function () {
    $connection = connect();
    $connection->send(new Frame('', opcode: Frame::OP_PING));
    subscribe('test-channel', connection: $connection);

    $channels = channels();
    Arr::first($channels->connections())->setLastSeenAt(time() - 60 * 10);

    (new PingInactiveConnections)->handle($channels);

    $connection->assertPinged();
    $connection->assertNotReceived('{"event":"pusher:ping"}');
});

it('sets the x-powered-by header', function () {
    $connection = connect();

    expect($connection->connection->response->getHeader('X-Powered-By')[0])->toBe('Laravel Reverb');
});

it('rejects a handshake with an invalid websocket key', function () {
    await(
        (new Browser($this->loop))->withTimeout(5)->request('GET', 'http://0.0.0.0:8080/app/reverb-key', [
            'Connection' => 'Upgrade',
            'Upgrade' => 'websocket',
            'Sec-WebSocket-Key' => 'invalid-key',
            'Sec-WebSocket-Version' => '13',
        ])
    );
})->throws(ResponseException::class, exceptionCode: 400);

it('rejects a handshake requesting an unsupported websocket version', function () {
    await(
        (new Browser($this->loop))->withTimeout(5)->request('GET', 'http://0.0.0.0:8080/app/reverb-key', [
            'Connection' => 'Upgrade',
            'Upgrade' => 'websocket',
            'Sec-WebSocket-Key' => 'dGhlIHNhbXBsZSBub25jZQ==',
            'Sec-WebSocket-Version' => '8',
        ])
    );
})->throws(ResponseException::class, exceptionCode: 426);

it('requires an upgrade for requests to the websocket route', function () {
    try {
        await((new Browser($this->loop))->withTimeout(5)->get('http://0.0.0.0:8080/app/reverb-key'));
    } catch (ResponseException $e) {
        expect($e->getCode())->toBe(426);
        expect($e->getResponse()->getHeaderLine('Upgrade'))->toBe('websocket');

        return;
    }

    $this->fail('Expected the request to be rejected.');
});

it('ignores the upgrade header on http routes', function () {
    $response = await((new Browser($this->loop))->withTimeout(5)->get('http://0.0.0.0:8080/up', [
        'Connection' => 'Upgrade',
        'Upgrade' => 'websocket',
        'Sec-WebSocket-Key' => 'dGhlIHNhbXBsZSBub25jZQ==',
        'Sec-WebSocket-Version' => '13',
    ]));

    expect($response->getStatusCode())->toBe(200);
});
