<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use JWTAuth;
use Tymon\JWTAuth\Http\Middleware\BaseMiddleware;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;

class JwtMiddleware extends BaseMiddleware
{
    /**
     * Handle an incoming request and validate the JWT token.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function handle($request, Closure $next)
{
    $response = null;

    try {
        $user = JWTAuth::parseToken()->authenticate();

        if (empty($user->auth_token)) {
            $response = [
                'status' => 401,
                'msg' => 'Authorization Token not found'
            ];
        } else {
            $currentToken = JWTAuth::getToken();
            if ($user->auth_token !== $currentToken) {
                $response = [
                    'status' => 403,
                    'msg' => 'Token is Expired'
                ];
            }
        }
    } catch (TokenInvalidException $e) {
        $response = [
            'status' => 402,
            'msg' => 'Token is Invalid'
        ];
    } catch (TokenExpiredException $e) {
        $response = [
            'status' => 403,
            'msg' => 'Token is Expired'
        ];
    } catch (Exception $e) {
        $response = [
            'status' => 401,
            'msg' => 'Authorization Token not found'
        ];
    }

    if ($response !== null) {
        return response()->json($response, $response['status']);
    }

    return $next($request);
}

}
