<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ApiDataLogger
{
    /**
     * Handle an incoming request.
     *
     * @param  Request  $request
     * @param  Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Store start time in request attribute for accuracy in terminate()
        $request->attributes->set('start_time', microtime(true));

        return $next($request);
    }

    /**
     * Handle tasks after response is sent.
     *
     * @param  Request  $request
     * @param  mixed  $response
     * @return void
     */
    public function terminate($request, $response): void
    {
        // Check if logging is disabled via environment variable
        if (env('API_DATALOGGER', 'true') === 'false') {
            return;
        }

        $startTime = $request->attributes->get('start_time', microtime(true));
        $endTime = microtime(true);
        $duration = number_format($endTime - $startTime, 3);

        $filename = 'api_data_logger_' . date('Y_m_d') . '.log';
        $logPath = storage_path('logs' . DIRECTORY_SEPARATOR . $filename);

        $data = sprintf(
            "Time: %s\nDuration: %s seconds\nIP Address: %s\nURL: %s\nMethod: %s\nBearer Token: %s\nInput: %s\nAttachment: %s\nOutput: %s\n%s\n\n",
            gmdate("F j, Y, g:i a"),
            $duration,
            $request->ip(),
            $request->fullUrl(),
            $request->method(),
            $request->bearerToken() ?? 'N/A',
            json_encode($request->all()),
            json_encode($_FILES),
            $response->getContent(),
            str_repeat("=", 20)
        );

        File::append($logPath, $data);
    }
}
