<?php

namespace Database\Factories;

use App\Models\Career;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssessmentResultFactory extends Factory
{
    protected $model = \App\Models\AssessmentResult::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'riasec_scores' => ['R' => 60, 'I' => 80, 'A' => 40, 'S' => 50, 'E' => 30, 'C' => 70],
            'big_five_scores' => ['Openness' => 75, 'Conscientiousness' => 65, 'Extraversion' => 45, 'Agreeableness' => 55, 'Neuroticism' => 35],
            'top_career_ids' => [],
            'crs' => 0,
            'chosen_career_id' => null,
        ];
    }
}
