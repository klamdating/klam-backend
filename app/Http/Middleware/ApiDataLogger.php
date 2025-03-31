<?php

/**
 * @Author: Arun
 * @Date:   2020-01-10 11:20:32
 * @Last Modified by:   Arun
 * @Last Modified time: 2020-01-10 11:37:10
 */


namespace App\Http\Middleware;

use Closure;

class ApiDataLogger
{
    private $startTime;
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {

        $this->startTime = microtime(true);
        return $next($request);
    }

    public function terminate($request, $response)
    {
		
        if (isset($_ENV['API_DATALOGGER']) && $_ENV['API_DATALOGGER'] == 'false'){
             return;
        }
        $end_time = microtime(true);
        $filename = 'api_data_logger_' . date('Y_m_d') . '.log';
        $data = 'Time: ' . gmdate("F j, Y, g:i a") . "\n";
        $data .= 'Duration: ' . number_format($end_time - LARAVEL_START, 3) . "\n";
        $data .= 'IP Address: ' . $request->ip() . "\n";
        $data .= 'URL: ' . $request->fullUrl() . "\n";
        $data .= 'Method: ' . $request->method() . "\n";
        $data .= 'Bearer Token: ' . $request->bearerToken() . "\n";
        $data .= 'Input: ' . json_encode($request->all()) . "\n";
		$data .= 'Attachment: ' . json_encode($_FILES) . "\n";
        $data .= 'Output: ' . $response->getContent() . "\n";
        \File::append(storage_path('logs' . DIRECTORY_SEPARATOR . $filename), $data . "\n" . str_repeat("=", 20) . "\n\n");
    }
}
