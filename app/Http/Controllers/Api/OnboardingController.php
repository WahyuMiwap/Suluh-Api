<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'age_range' => $user->age_range,
                'education_level' => $user->education_level,
                'major' => $user->major,
                'university_name' => $user->university_name,
                'work_experience' => $user->work_experience,
                'province' => $user->province,
                'exploration_readiness' => $user->exploration_readiness,
                'support_level' => $user->support_level,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'age_range' => 'required|string|max:20',
            'education_level' => 'required|string|max:50',
            'major' => 'required|string|max:100',
            'university_name' => 'required|string|max:150',
            'work_experience' => 'required|string|max:20',
            'province' => 'required|string|max:100',
            'exploration_readiness' => 'required|string|max:20',
            'support_level' => 'required|string|max:20',
        ]);

        $user = $request->user();
        $user->update($data);

        \App\Models\LlmNarrativeCache::where('user_id', $user->id)->delete();

        return response()->json([
            'message' => 'Onboarding berhasil disimpan.',
            'data' => $data,
        ]);
    }
}
