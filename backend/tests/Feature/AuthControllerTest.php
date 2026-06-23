<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    public function test_login_accepts_plaintext_passwords_for_existing_users(): void
    {
        DB::table('users')->insert([
            'name' => 'venkat',
            'email' => 'venkat@example.com',
            'password' => 'venkat',
            'role' => 'member',
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'venkat',
            'password' => 'venkat',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email'],
            ]);
    }
}
