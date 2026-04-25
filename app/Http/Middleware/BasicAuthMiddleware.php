<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BasicAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        // Для API всегда возвращаем JSON ошибку, а не редирект
        if (!isset($_SERVER['PHP_AUTH_USER'])) {
            return response()->json([
                'message' => 'Требуется аутентификация'
            ], 401, [
                'WWW-Authenticate' => 'Basic realm="Ledger API"'
            ]);
        }

        $credentials = [
            'email' => $_SERVER['PHP_AUTH_USER'],
            'password' => $_SERVER['PHP_AUTH_PW'] ?? '',
        ];

        if (!Auth::attempt($credentials)) {
            return response()->json([
                'message' => 'Неверные учётные данные'
            ], 401, [
                'WWW-Authenticate' => 'Basic realm="Ledger API"'
            ]);
        }

        return $next($request);
    }
}
