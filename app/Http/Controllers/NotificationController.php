<?php

namespace App\Http\Controllers;

use App\Models\SchoolNotification;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function markRead(SchoolNotification $notification): JsonResponse
    {
        $notification->update(['is_read' => true]);

        return response()->json(['ok' => true]);
    }

    public function markAllRead(): JsonResponse
    {
        SchoolNotification::where('is_read', false)->update(['is_read' => true]);

        return response()->json(['ok' => true]);
    }
}
