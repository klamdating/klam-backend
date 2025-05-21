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
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (empty($user->auth_token)) {
                return response()->json([
                    'status' => 401,
                    'msg' => 'Authorization Token not found'
                ], 401);
            }

            $currentToken = JWTAuth::getToken();

            if ($user->auth_token !== $currentToken) {
                return response()->json([
                    'status' => 403,
                    'msg' => 'Token is Expired'
                ], 403);
            }

        } catch (TokenInvalidException $e) {
            return response()->json([
                'status' => 402,
                'msg' => 'Token is Invalid'
            ], 402);

        } catch (TokenExpiredException $e) {
            return response()->json([
                'status' => 403,
                'msg' => 'Token is Expired'
            ], 403);

        } catch (Exception $e) {
            return response()->json([
                'status' => 401,
                'msg' => 'Authorization Token not found'
            ], 401);
        }

        return $next($request);
    }
}
