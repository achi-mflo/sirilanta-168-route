<?php

namespace App\Services;

use App\Models\SystemLog;
use Illuminate\Support\Facades\Auth;

class LogService
{
    public function log($level, $module, $message, $context = [], $relations = [])
    {
        $data = [
            'level' => $level,
            'module' => $module,
            'message' => $message,
            'context' => $context,
            'user_id' => Auth::check() ? Auth::id() : null
        ];

        // ✅ merge ความสัมพันธ์ที่ส่งมา เช่น ['booking_id' => 1, 'route_id' => 2]
        $data = array_merge($data, $relations);

        SystemLog::create($data);
    }

    public function info($module, $message, $context = [], $relations = [])
    {
        $this->log('info', $module, $message, $context, $relations);
    }

    public function error($module, $message, $context = [], $relations = [])
    {
        $this->log('error', $module, $message, $context, $relations);
    }

    public function warning($module, $message, $context = [], $relations = [])
    {
        $this->log('warning', $module, $message, $context, $relations);
    }
}
