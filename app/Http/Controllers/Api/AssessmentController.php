<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\Eloquent\AssessmentRepository;
use App\Services\ScoringService;
use App\Services\LLMNarrativeService;

class AssessmentController extends Controller
{
    public function __construct(
        private readonly AssessmentRepository  $assessmentRepo,
        private readonly ScoringService       $scoring,
        private readonly LLMNarrativeService  $llm,
    ) {}

    public function submit(Request $request)
    {
        $questions = $this->assessmentRepo->getActiveQuestions();

        $rules = [];
        foreach ($questions as $q) {
            if ($q['type'] === 'scale') {
                $rules['answers.' . $q['id']] = 'nullable|integer|min:1|max:10';
            } elseif ($q['type'] === 'single_choice') {
                $rules['answers.' . $q['id']] = 'nullable|string|in:a,b,c,d';
            } else {
                $rules['answers.' . $q['id']] = 'nullable|string|max:2000';
            }
        }

        $validated = $request->validate($rules);
        $answers   = $validated['answers'] ?? [];

        $scores     = $this->scoring->calculateScores($answers, $questions);
        $topCareers = $this->scoring->getTopCareers(
            $scores['riasec'],
            3,
            $request->user()->major
        );
        $topCareerIds = array_column($topCareers, 'id');

        $result = $this->assessmentRepo->saveResult(
            $request->user()->id,
            $scores,
            $topCareerIds
        );

        $this->llm->generate($request->user()->id, 'career_recommendation', [
            'riasec'   => $scores['riasec'],
            'big_five' => $scores['big_five'],
            'top'      => $topCareerIds,
            'major'    => $request->user()->major,
        ]);

        return response()->json([
            'message' => 'Asesmen berhasil dikirim.',
            'result'  => [
                'id'          => $result->id,
                'riasec'      => $scores['riasec'],
                'big_five'    => $scores['big_five'],
                'top_careers' => $topCareers,
            ],
        ]);
    }

    public function latest(Request $request)
    {
        $result = $this->assessmentRepo->getLatestResult($request->user()->id);

        if (!$result) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/assessment-result-not-found',
                'title' => 'Hasil Asesmen Belum Tersedia',
                'status' => 404,
                'detail' => 'Belum ada hasil asesmen yang dapat ditampilkan.',
                'error_code' => 'assessment_result_not_found',
            ], 404);
        }

        return response()->json([
            'data' => [
                'id' => $result->id,
                'riasec' => $result->riasec_scores ?? [],
                'big_five' => $result->big_five_scores ?? [],
                'top_career_ids' => $result->top_career_ids ?? [],
                'chosen_career_id' => $result->chosen_career_id,
                'created_at' => $result->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function recommendations(Request $request)
    {
        $result = $this->assessmentRepo->getLatestResult($request->user()->id);

        if (!$result) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/assessment-result-not-found',
                'title' => 'Hasil Asesmen Belum Tersedia',
                'status' => 404,
                'detail' => 'Belum ada hasil asesmen yang dapat ditampilkan.',
                'error_code' => 'assessment_result_not_found',
            ], 404);
        }

        $scores = $result->riasec_scores ?? [];
        $recommended = $this->scoring->getTopCareers(
            $scores,
            3,
            $request->user()->major
        );

        return response()->json([
            'data' => $recommended,
        ]);
    }
}
