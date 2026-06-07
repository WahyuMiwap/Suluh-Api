<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserJourneyStateService;

class StateController extends Controller
{
    public function __construct(
        private readonly UserJourneyStateService $stateService,
    ) {}

    public function show()
    {
        $state = $this->stateService->getState(auth()->user());

        return response()->json(['data' => $state]);
    }
}
