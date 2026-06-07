<?php

namespace Tests\Feature\Api;

use App\Models\AssessmentResult;
use App\Models\Career;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ProgressTest extends TestCase
{
    use RefreshDatabase;

    private function createFullFlowUser(): array
    {
        $career = Career::factory()->create(['is_active' => true]);
        $skill = Skill::factory()->create(['career_id' => $career->id]);
        $user = User::factory()->create([
            'current_career_id' => $career->id,
            'age_range' => '18-22',
            'education_level' => 's1_ongoing',
            'major' => 'Informatika',
            'university_name' => 'Universitas Test',
            'work_experience' => 'none',
            'province' => 'Jawa Timur',
            'exploration_readiness' => 'guided',
            'support_level' => 'some_support',
        ]);
        AssessmentResult::factory()->create([
            'user_id' => $user->id,
            'top_career_ids' => [$career->id],
        ]);
        $token = JWTAuth::fromUser($user);
        return [$user, $token, $career, $skill];
    }

    public function test_update_progress(): void
    {
        [$user, $token, $career, $skill] = $this->createFullFlowUser();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->patchJson('/api/v1/progress/update', [
            'skill_id' => $skill->id,
            'status'   => 'learning',
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Status skill berhasil diperbarui.']);
    }

    public function test_update_progress_invalid_status(): void
    {
        [$user, $token, $career, $skill] = $this->createFullFlowUser();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->patchJson('/api/v1/progress/update', [
            'skill_id' => $skill->id,
            'status'   => 'invalid_status',
        ]);

        $response->assertStatus(422);
    }

    public function test_update_progress_without_jwt(): void
    {
        $response = $this->patchJson('/api/v1/progress/update', []);

        $response->assertStatus(401);
    }
}
