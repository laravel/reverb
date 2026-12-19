<?php

namespace Laravel\Reverb\Jobs;

use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Str;
use Laravel\Reverb\Contracts\ApplicationProvider;
use Laravel\Reverb\Contracts\Connection;
use Laravel\Reverb\Events\ConnectionPruned;
use Laravel\Reverb\Loggers\Log;
use Laravel\Reverb\Protocols\Pusher\Channels\ChannelConnection;
use Laravel\Reverb\Protocols\Pusher\ConnectionRegistry;
use Laravel\Reverb\Protocols\Pusher\Contracts\ChannelManager;

class PruneStaleConnections
{
    use Dispatchable;

    /**
     * Execute the job.
     */
    public function handle(ChannelManager $channels): void
    {
        Log::info('Pruning Stale Connections');

        $connections = app(ConnectionRegistry::class);

        app(ApplicationProvider::class)
            ->all()
            ->each(function ($application) use ($channels, $connections) {
                foreach ($connections->for($application) as $connection) {
                    if (! $connection->isStale()) {
                        continue;
                    }

                    $connection->send(json_encode([
                        'event' => 'pusher:error',
                        'data' => json_encode([
                            'code' => 4201,
                            'message' => 'Pong reply not received in time',
                        ]),
                    ]));

                    $connections->remove($connection);

                    $manager = $channels->for($connection->app());

                    // Keep the subscriber data, such as the presence user, for event listeners...
                    $channelConnection = $this->channelConnection($manager, $connection);

                    $manager->unsubscribeFromAll($connection);

                    $connection->disconnect();

                    Log::info('Connection Pruned', $connection->id());

                    ConnectionPruned::dispatch($channelConnection);
                }
            });
    }

    /**
     * Find the channel connection for the given connection, preferring one with verified user data.
     */
    protected function channelConnection(ChannelManager $manager, Connection $connection): ChannelConnection
    {
        $found = null;

        foreach ($connection->channels() as $channel) {
            $channelConnection = $manager->find($channel)?->find($connection);

            // Public channels do not verify the user data sent by the client...
            if (Str::startsWith($channel, ['private-', 'presence-']) && $channelConnection?->data('user_id') !== null) {
                return $channelConnection;
            }

            $found ??= $channelConnection;
        }

        return $found ?? new ChannelConnection($connection);
    }
}
