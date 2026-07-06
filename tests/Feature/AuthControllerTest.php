<?php

declare(strict_types = 1);

namespace Tests\Feature;

final class AuthControllerTest extends FeatureTestCase
{
    public function test_root_route_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_screen_is_displayed_for_guest(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('login');
    }

    public function test_authenticated_user_is_redirected_from_login_screen_to_home(): void
    {
        $user = $this->createUser($this->createGroup());

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(route('home'));
    }

    public function test_login_with_valid_credentials_redirects_to_home(): void
    {
        $user = $this->createUser($this->createGroup(), ['login' => 'joao.silva'], 'senha-forte');

        $response = $this->post('/login', [
            'login'    => 'joao.silva',
            'password' => 'senha-forte',
        ]);

        $response->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_incorrect_password_returns_error_and_keeps_guest(): void
    {
        $this->createUser($this->createGroup(), ['login' => 'joao.silva'], 'senha-forte');

        $response = $this->from('/login')->post('/login', [
            'login'    => 'joao.silva',
            'password' => 'senha-errada',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $response->assertSessionHasInput('login', 'joao.silva');
        $this->assertGuest();
    }

    public function test_login_with_nonexistent_user_returns_error(): void
    {
        $response = $this->from('/login')->post('/login', [
            'login'    => 'nao.existe',
            'password' => 'qualquer-senha',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_requires_login_and_password(): void
    {
        $response = $this->from('/login')->post('/login', []);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['login', 'password']);
        $this->assertGuest();
    }

    public function test_logout_ends_session_and_redirects_to_login(): void
    {
        $user = $this->createUser($this->createGroup());

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_logout_requires_authentication(): void
    {
        $this->post('/logout')->assertRedirect(route('login'));
    }

    public function test_home_requires_authentication(): void
    {
        $this->get('/home')->assertRedirect(route('login'));
    }

    public function test_home_is_displayed_for_authenticated_user(): void
    {
        $user = $this->createUser($this->createGroup());

        $this->actingAs($user)
            ->get('/home')
            ->assertOk()
            ->assertViewIs('dashboard');
    }
}
