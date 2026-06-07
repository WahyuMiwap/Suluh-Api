<?php

namespace App\Services;

use App\Models\AssessmentResult;
use App\Models\User;

class UserJourneyStateService
{
    private const ONBOARDING_FIELDS = [
        'age_range', 'education_level', 'major', 'university_name',
        'work_experience', 'province', 'exploration_readiness', 'support_level',
    ];

    public function getState(User $user): array
    {
        $onboardingCompleted = $this->hasCompletedOnboarding($user);
        $assessmentCompleted = AssessmentResult::where('user_id', $user->id)->exists();
        $careerSelected = !empty($user->current_career_id);

        $state = match (true) {
            !$onboardingCompleted => 'onboarding_required',
            !$assessmentCompleted => 'assessment_required',
            !$careerSelected => 'career_selection_required',
            default => 'roadmap_ready',
        };

        return [
            'state' => $state,
            'requirements' => [
                'onboarding_completed' => $onboardingCompleted,
                'assessment_completed' => $assessmentCompleted,
                'career_selected' => $careerSelected,
                'roadmap_ready' => $state === 'roadmap_ready',
            ],
            'next_action' => $this->nextAction($state),
        ];
    }

    public function hasCompletedOnboarding(User $user): bool
    {
        foreach (self::ONBOARDING_FIELDS as $field) {
            if (empty($user->$field)) {
                return false;
            }
        }
        return true;
    }

    private function nextAction(string $state): ?array
    {
        return match ($state) {
            'onboarding_required' => [
                'method' => 'PUT',
                'path' => '/api/v1/me/onboarding',
            ],
            'assessment_required' => [
                'method' => 'POST',
                'path' => '/api/v1/assessment/submit',
            ],
            'career_selection_required' => [
                'method' => 'GET',
                'path' => '/api/v1/assessments/latest/recommendations',
            ],
            default => null,
        };
    }
}
