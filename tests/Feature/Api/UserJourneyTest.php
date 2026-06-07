<?php

namespace Tests\Feature\Api;

use App\Models\AssessmentResult;
use App\Models\Career;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class UserJourneyTest extends TestCase
{
    use RefreshDatabase;

    private function freshUserToken(): string
    {
        return JWTAuth::fromUser(User::factory()->withoutOnboarding()->create());
    }

    private function onboardedUserToken(): string
    {
        $user = User::factory()->create([
            'age_range' => '18-22',
            'education_level' => 's1_ongoing',
            'major' => 'Informatika',
            'university_name' => 'Universitas Test',
            'work_experience' => 'none',
            'province' => 'Jawa Timur',
            'exploration_readiness' => 'guided',
            'support_level' => 'some_support',
        ]);
        return JWTAuth::fromUser($user);
    }

    public function test_guest_cannot_access_state(): void
    {
        $response = $this->getJson('/api/v1/me/state');
        $response->assertStatus(401);
    }

    public function test_fresh_user_state_is_onboarding_required(): void
    {
        $token = $this->freshUserToken();
        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->getJson('/api/v1/me/state');

        $response->assertStatus(200)
            ->assertJsonPath('data.state', 'onboarding_required')
            ->assertJsonPath('data.requirements.onboarding_completed', false)
            ->assertJsonPath('data.requirements.assessment_completed', false)
            ->assertJsonPath('data.requirements.career_selected', false)
            ->assertJsonPath('data.requirements.roadmap_ready', false);
    }

    public function test_onboarded_user_state_is_assessment_required(): void
    {
        $token = $this->onboardedUserToken();
        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->getJson('/api/v1/me/state');

        $response->assertStatus(200)
            ->assertJsonPath('data.state', 'assessment_required')
            ->assertJsonPath('data.requirements.onboarding_completed', true);
    }

    public function test_assessed_user_state_is_career_selection_required(): void
    {
        $career = Career::factory()->create(['is_active' => true]);
        $user = User::factory()->create([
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

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->getJson('/api/v1/me/state');

        $response->assertStatus(200)
            ->assertJsonPath('data.state', 'career_selection_required')
            ->assertJsonPath('data.requirements.assessment_completed', true)
            ->assertJsonPath('data.requirements.career_selected', false);
    }

    public function test_onboarding_update_and_read(): void
    {
        $token = $this->freshUserToken();

        $payload = [
            'age_range' => '23-27',
            'education_level' => 's1_graduated',
            'major' => 'Ilmu Komputer',
            'university_name' => 'Universitas Indonesia',
            'work_experience' => '1-2_years',
            'province' => 'DKI Jakarta',
            'exploration_readiness' => 'very_comfortable',
            'support_level' => 'very_supported',
        ];

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->putJson('/api/v1/me/onboarding', $payload);
        $response->assertStatus(200)
            ->assertJson(['message' => 'Onboarding berhasil disimpan.']);

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->getJson('/api/v1/me/onboarding');
        $response->assertStatus(200)
            ->assertJsonPath('data.major', 'Ilmu Komputer');
    }

    public function test_guest_cannot_see_assessment_latest(): void
    {
        $this->getJson('/api/v1/assessments/latest')->assertStatus(401);
    }

    public function test_non_onboarded_user_cannot_submit_assessment(): void
    {
        $token = $this->freshUserToken();
        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->postJson('/api/v1/assessment/submit', []);
        $response->assertStatus(403);
    }

    public function test_career_selection_without_assessment_returns_403(): void
    {
        $token = $this->onboardedUserToken();
        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->putJson('/api/v1/me/career-selection', ['career_id' => 1]);
        $response->assertStatus(403);
    }

    public function test_career_selection_flow(): void
    {
        $career = Career::factory()->create(['is_active' => true]);
        $user = User::factory()->create([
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

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->putJson('/api/v1/me/career-selection', ['career_id' => $career->id]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Karir berhasil dipilih.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'current_career_id' => $career->id,
        ]);
    }

    public function test_guest_cannot_see_careers_detail(): void
    {
        $this->getJson('/api/v1/careers/1')->assertStatus(401);
    }
}
