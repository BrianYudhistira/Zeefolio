<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('api login issues a sanctum bearer token for valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'api@example.com',
        'password' => 'password123',
        'photo_path' => 'users/photos/avatar.jpg',
        'status' => 'active',
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'api@example.com',
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.user.image_profile', $user->photo_url);

    expect($response->json('data.token'))->toBeString()->not->toBeEmpty();
    expect($user->tokens()->count())->toBe(1);
});

test('api login rejects invalid credentials and banned users', function () {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'password123',
        'status' => 'active',
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'user@example.com',
        'password' => 'wrong-password',
    ])
        ->assertStatus(401)
        ->assertJsonPath('success', false);

    User::factory()->create([
        'email' => 'banned@example.com',
        'password' => 'password123',
        'status' => 'banned',
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'banned@example.com',
        'password' => 'password123',
    ])
        ->assertStatus(403)
        ->assertJsonPath('success', false);
});

test('protected sanctum endpoints require a valid bearer token and revoke on logout', function () {
    $user = User::factory()->create([
        'email' => 'sanctum@example.com',
        'password' => 'password123',
        'photo_path' => 'users/photos/profile.png',
        'status' => 'active',
    ]);

    $this->post('/api/auth/logout')
        ->assertStatus(401)
        ->assertJsonStructure(['message']);

    $this->getJson('/api/auth/me')
        ->assertStatus(401);

    $this->getJson('/api/auth/image-profile')
        ->assertStatus(401);

    $token = $user->createToken('mobile-app')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.image_profile', $user->photo_url);

    $this->withToken($token)
        ->getJson('/api/auth/image-profile')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.photo_path', 'users/photos/profile.png')
        ->assertJsonPath('data.image_profile', $user->photo_url);

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($user->tokens()->count())->toBe(0);

    // Clear auth guards so next request re-authenticates using the revoked bearer token
    app('auth')->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertStatus(401);
});
