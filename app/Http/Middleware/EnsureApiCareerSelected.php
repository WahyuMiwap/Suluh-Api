<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiCareerSelected
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && empty($user->current_career_id)) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/career-selection-required',
                'title' => 'Pemilihan Karir Diperlukan',
                'status' => 403,
                'detail' => 'Pilih karir dari hasil asesmen terlebih dahulu untuk membuka roadmap dan fitur lanjutan.',
                'error_code' => 'career_selection_required',
                'next_action' => [
                    'method' => 'PUT',
                    'path' => '/api/v1/me/career-selection',
                ],
            ], 403);
        }

        return $next($request);
    }
}
