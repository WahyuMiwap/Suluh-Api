<?php

namespace App\Http\Middleware;

use App\Services\UserJourneyStateService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiOnboardingCompleted
{
    public function __construct(
        private readonly UserJourneyStateService $stateService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$this->stateService->hasCompletedOnboarding($user)) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/onboarding-required',
                'title' => 'Onboarding Wajib Diselesaikan',
                'status' => 403,
                'detail' => 'Lengkapi data profil awal terlebih dahulu sebelum melanjutkan.',
                'error_code' => 'onboarding_required',
                'next_action' => [
                    'method' => 'PUT',
                    'path' => '/api/v1/me/onboarding',
                ],
            ], 403);
        }

        return $next($request);
    }
}
