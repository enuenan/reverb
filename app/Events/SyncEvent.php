<?php

namespace App\Events;

use App\Models\User;
use App\Models\SyncLog;
use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Support\Facades\Log;

class SyncEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $user;
    public SyncLog $sync_log;

    /**
     * Create a new event instance.
     */
    public function __construct(User $user, SyncLog $sync_log)
    {
        $this->user = $user;
        $this->sync_log = $sync_log;
    }

    public function broadcastOn()
    {
        // FIX: Use $this->user->id instead of $this->user?->user_id
        return new PrivateChannel('sync.status.' . $this->user->id);
    }

    public function broadcastWith(): array
    {
        Log::info('Broadcasting data prepared', [
            'log_id' => $this->sync_log->id,
            'status' => $this->sync_log->status,
            'user_id' => $this->sync_log->user_id
        ]);

        // Ensure we have fresh user data
        $this->sync_log->load('user');

        return [
            'status' => $this->sync_log->status, // Make sure this key exists
            'message' => $this->getStatusMessage(),
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    private function getStatusMessage(): string
    {
        return match ($this->sync_log->status) {
            'start' => 'Your sync process has started...',
            'running' => 'Your sync is in progress...',
            'finished' => 'Your sync completed successfully!',
            default => 'Your sync status updated',
        };
    }
}
