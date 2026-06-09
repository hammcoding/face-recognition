<?php

namespace App\Helpers;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class AuditLogHelper
{
    public static function log(string $activity, ?Request $request = null)
    {
        $request = $request ?? request();
        AuditLog::create([
            'user_id' => Auth::id(),
            'activity' => $activity,
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'user_agent' => $request->userAgent() ?? 'Unknown',
        ]);
    }
}
