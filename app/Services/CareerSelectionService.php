<?php

namespace App\Services;

use App\Models\AssessmentResult;
use App\Models\Career;
use App\Models\User;
use App\Events\CareerChosen;

class CareerSelectionService
{
    public function __construct(
        private readonly RoadmapGeneratorService $roadmapGenerator,
    ) {}

    public function selectCareer(User $user, int $careerId): array
    {
        $career = Career::where('is_active', true)->findOrFail($careerId);

        $latestResult = AssessmentResult::where('user_id', $user->id)->latest()->first();

        $topIds = $latestResult?->top_career_ids ?? [];

        if (!empty($topIds) && !in_array($careerId, $topIds)) {
            abort(422, json_encode([
                'type' => 'https://api.suluh.app/problems/career-not-recommended',
                'title' => 'Career Not Recommended',
                'status' => 422,
                'detail' => 'Karir yang dipilih tidak termasuk dalam rekomendasi asesmen.',
            ]));
        }

        $user->update(['current_career_id' => $career->id]);

        if ($latestResult) {
            $latestResult->update(['chosen_career_id' => $career->id]);
        }

        $stages = $this->roadmapGenerator->generate($user->id, $career->id);

        $createdCount = 0;
        foreach ($stages as $stage) {
            $progress = \App\Models\UserProgress::firstOrCreate(
                ['user_id' => $user->id, 'skill_id' => $stage['skill_id']],
                ['status' => $stage['status']]
            );
            if ($progress->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        \Log::info("Career selected via API", [
            'user_id' => $user->id,
            'career_id' => $career->id,
            'career_name' => $career->name,
            'stages_count' => count($stages),
            'progress_created' => $createdCount,
        ]);

        CareerChosen::dispatch($user, $career);

        return [
            'career' => [
                'id' => $career->id,
                'name' => $career->name,
            ],
            'roadmap' => [
                'total_skills' => count($stages),
            ],
        ];
    }
}
