<?php

namespace App\Http\Middleware;

use App\Models\AssessmentResult;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiAssessmentCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !AssessmentResult::where('user_id', $user->id)->exists()) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/assessment-required',
                'title' => 'Asesmen Wajib Diselesaikan',
                'status' => 403,
                'detail' => 'Selesaikan asesmen karir terlebih dahulu untuk menggunakan fitur ini.',
                'error_code' => 'assessment_required',
                'next_action' => [
                    'method' => 'POST',
                    'path' => '/api/v1/assessment/submit',
                ],
            ], 403);
        }

        return $next($request);
    }
}
