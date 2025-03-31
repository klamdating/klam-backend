<?php

namespace App\Http\Middleware;

use Closure;
use JWTAuth;
use Exception;
use Tymon\JWTAuth\Http\Middleware\BaseMiddleware;

class JwtMiddleware extends BaseMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    { 
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if($user->auth_token==''){
                return response()->json(['status' => 401 ,'msg' => 'Authorization Token not found']);
            }else{
                $useToken = JWTAuth::getToken();
                if($user->auth_token!=$useToken){
                    return response()->json(['status' => 403 ,'msg' => 'Token is Expired']);
                }
            }
        } catch (Exception $e) {
            if ($e instanceof \Tymon\JWTAuth\Exceptions\TokenInvalidException){
                return response()->json(['status' => 402 ,'msg' => 'Token is Invalid']);
            }else if ($e instanceof \Tymon\JWTAuth\Exceptions\TokenExpiredException){
                return response()->json(['status' => 403 ,'msg' => 'Token is Expired']);

            }else{
                return response()->json(['status' => 401 ,'msg' => 'Authorization Token not found']);
            }
        }
        return $next($request);
    }

}