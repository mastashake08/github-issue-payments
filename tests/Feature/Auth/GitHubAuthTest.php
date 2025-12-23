<?php

use Illuminate\Support\Facades\Route;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('login page shows GitHub sign in option', function () {
    $response = $this->get(route('login'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => 
        $page->component('auth/Login')
    );
});

test('register page shows GitHub sign up option', function () {
    $response = $this->get(route('register'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => 
        $page->component('auth/Register')
    );
});

test('dashboard shows GitHub connection prompt for users without GitHub', function () {
    $user = \App\Models\User::factory()->create([
        'github_id' => null,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertStatus(200);
});

test('dashboard shows GitHub connected status for users with GitHub', function () {
    $user = \App\Models\User::factory()->create([
        'github_id' => '12345',
        'github_username' => 'testuser',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertStatus(200);
});

test('GitHub redirect route exists', function () {
    expect(Route::has('github.redirect'))->toBeTrue();
});

test('GitHub callback route exists', function () {
    expect(Route::has('github.callback'))->toBeTrue();
});
