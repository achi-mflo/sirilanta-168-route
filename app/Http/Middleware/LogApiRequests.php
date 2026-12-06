<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

class LogApiRequests
{
    public function handle(Request $request, Closure $next)
    {
        $apiKey = $request->header('X-API-KEY', 'unknown');

        // sanitize API key สำหรับชื่อไฟล์
        $safeApiKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $apiKey);

        // สร้าง log channel dynamic ตาม API Key
        $logger = new Logger('api_' . $safeApiKey);
        $logPath = storage_path("logs/api_{$safeApiKey}.log");
        $logger->pushHandler(new StreamHandler($logPath, Logger::INFO));

        // สร้างข้อความ log แบบ dynamic
        $message = sprintf(
            '%s Request to %s',
            strtoupper($request->method()),
            $request->fullUrl()
        );

        $logger->info($message, [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            // 'headers' => $request->headers->all(),
            'body' => $request->all(),
        ]);

        return $next($request);
    }
}
