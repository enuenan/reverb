<?php

namespace App\Http\Controllers;

use App\Models\SyncLog;
use App\Events\SyncEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class SyncController extends Controller
{
    public static function startSync(Request $request)
    {
        $user = Auth::user();

        Log::info('Starting sync for user', ['user_id' => $user->id, 'user_name' => $user->name]);

        // Step 1: Create initial sync log for this user
        $syncLogStart = SyncLog::create([
            'user_id' => $user->id,
            'status' => 'start'
        ]);

        // Broadcast immediately
        broadcast(new SyncEvent($user, $syncLogStart))->toOthers();
        Log::info('Start event broadcasted to user: ' . $user->id);

        // Add small delay to see the status change
        usleep(500000); // 0.5 seconds

        // Step 2: Create running status
        $syncLogRunning = SyncLog::create([
            'user_id' => $user->id,
            'status' => 'running'
        ]);

        broadcast(new SyncEvent($user, $syncLogRunning))->toOthers();
        Log::info('Running event broadcasted');

        usleep(1000000); // 1 second

        // Step 3: Create finished status
        $syncLogFinished = SyncLog::create([
            'user_id' => $user->id,
            'status' => 'finished'
        ]);

        broadcast(new SyncEvent($user, $syncLogFinished))->toOthers();
        Log::info('Finished event broadcasted');

        return response()->json([
            'message' => 'Sync process started',
            'sync_log_id' => $syncLogFinished->id,
            'user_name' => $user->name,
            'user_id' => $user->id,
        ]);
    }
}
