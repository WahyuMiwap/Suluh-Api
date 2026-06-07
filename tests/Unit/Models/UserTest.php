<?php

namespace Tests\Unit\Models;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_university_name_is_normalized_on_save(): void
    {
        $user1 = User::factory()->create(['university_name' => 'unesa']);
        $this->assertEquals('Universitas Negeri Surabaya', $user1->university_name);

        $user2 = User::factory()->create(['university_name' => 'ITS']);
        $this->assertEquals('Institut Teknologi Sepuluh Nopember', $user2->university_name);

        $user3 = User::factory()->create(['university_name' => 'univ brawijaya']);
        $this->assertEquals('Universitas Brawijaya', $user3->university_name);

        $user4 = User::factory()->create(['university_name' => 'Universitas Indonesia']);
        $this->assertEquals('Universitas Indonesia', $user4->university_name);

        $user5 = User::factory()->create(['university_name' => 'Unesa ']);
        $this->assertEquals('Universitas Negeri Surabaya', $user5->university_name);

        $user6 = User::factory()->create(['university_name' => 'Kampus antah berantah']);
        $this->assertEquals('Kampus antah berantah', $user6->university_name);
    }
}
