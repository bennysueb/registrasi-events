<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TraceRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $logData = [
            'time' => date('Y-m-d H:i:s'),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'ip' => $request->ip(),
            'host' => $request->getHost(),
        ];
        
        file_put_contents(base_path('trace_hit.txt'), json_encode($logData, JSON_PRETTY_PRINT) . "\n\n", FILE_APPEND);
        
        try {
            $response = $next($request);
            file_put_contents(base_path('trace_hit.txt'), "Response: " . $response->getStatusCode() . "\n\n", FILE_APPEND);
            return $response;
        } catch (\Exception $e) {
            file_put_contents(base_path('trace_hit.txt'), "Exception: " . get_class($e) . " - " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n", FILE_APPEND);
            throw $e;
        }
    }
}
