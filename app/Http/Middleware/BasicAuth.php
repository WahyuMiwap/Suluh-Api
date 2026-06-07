<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization', '');

        if (! str_starts_with($header, 'Basic ')) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/basic-auth-required',
                'title' => 'Autentikasi Diperlukan',
                'status' => 401,
                'detail' => 'Header Basic Auth wajib dikirim untuk mengakses endpoint ini.',
                'error_code' => 'basic_auth_required',
            ], 401);
        }

        $decoded = base64_decode(substr($header, 6));
        [$email, $password] = array_pad(explode(':', $decoded, 2), 2, '');

        if (! $email || ! $password) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/invalid-basic-auth-format',
                'title' => 'Format Autentikasi Tidak Valid',
                'status' => 401,
                'detail' => 'Format Basic Auth tidak valid.',
                'error_code' => 'invalid_basic_auth_format',
            ], 401);
        }

        if (! Auth::once(['email' => $email, 'password' => $password])) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/invalid-credentials',
                'title' => 'Kredensial Tidak Valid',
                'status' => 401,
                'detail' => 'Email atau kata sandi tidak cocok.',
                'error_code' => 'invalid_credentials',
            ], 401);
        }

        return $next($request);
    }
}
