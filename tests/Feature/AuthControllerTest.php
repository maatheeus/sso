<?php

declare(strict_types = 1);

namespace Tests\Feature;

final class AuthControllerTest extends FeatureTestCase
{
    public function test_rota_raiz_redireciona_visitante_para_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_tela_de_login_e_exibida_para_visitante(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('login');
    }

    public function test_usuario_autenticado_e_redirecionado_da_tela_de_login_para_home(): void
    {
        $user = $this->createUser($this->createGroup());

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(route('home'));
    }

    public function test_login_com_credenciais_validas_redireciona_para_home(): void
    {
        $user = $this->createUser($this->createGroup(), ['login' => 'joao.silva'], 'senha-forte');

        $response = $this->post('/login', [
            'login'    => 'joao.silva',
            'password' => 'senha-forte',
        ]);

        $response->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_com_senha_incorreta_retorna_erro_e_mantem_visitante(): void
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

    public function test_login_com_usuario_inexistente_retorna_erro(): void
    {
        $response = $this->from('/login')->post('/login', [
            'login'    => 'nao.existe',
            'password' => 'qualquer-senha',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_exige_login_e_senha(): void
    {
        $response = $this->from('/login')->post('/login', []);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['login', 'password']);
        $this->assertGuest();
    }

    public function test_logout_encerra_a_sessao_e_redireciona_para_login(): void
    {
        $user = $this->createUser($this->createGroup());

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_logout_exige_autenticacao(): void
    {
        $this->post('/logout')->assertRedirect(route('login'));
    }

    public function test_home_exige_autenticacao(): void
    {
        $this->get('/home')->assertRedirect(route('login'));
    }

    public function test_home_e_exibida_para_usuario_autenticado(): void
    {
        $user = $this->createUser($this->createGroup());

        $this->actingAs($user)
            ->get('/home')
            ->assertOk()
            ->assertViewIs('dashboard');
    }
}
