<?php

declare(strict_types = 1);

namespace Tests\Unit\Auth;

use App\Auth\LegacyUserProvider;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class LegacyUserProviderTest extends TestCase
{
    use CreatesLegacyTables;

    private LegacyUserProvider $provider;

    /**
     * Salt efetivo usado pelo provider: env('LEGACY_PASSWORD_SALT') quando definido,
     * senão o salt passado ao construtor.
     */
    private string $salt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        $this->salt     = (string) env('LEGACY_PASSWORD_SALT', 'salt-do-construtor');
        $this->provider = new LegacyUserProvider(User::class, 'salt-do-construtor');
    }

    public function test_construtor_prioriza_env_com_fallback_para_o_salt_informado(): void
    {
        $property = new \ReflectionProperty(LegacyUserProvider::class, 'salt');

        $this->assertSame($this->salt, $property->getValue($this->provider));
    }

    public function test_needs_rehash_sempre_retorna_false(): void
    {
        $this->assertFalse($this->provider->needsRehash(md5('qualquer-coisa')));
        $this->assertFalse($this->provider->needsRehash(''));
        $this->assertFalse($this->provider->needsRehash(password_hash('secret', PASSWORD_BCRYPT)));
    }

    public function test_update_remember_token_e_no_op(): void
    {
        $user                 = new User();
        $user->remember_token = 'token-original';

        $this->provider->updateRememberToken($user, 'token-novo');

        $this->assertSame('token-original', $user->remember_token);
        $this->assertFalse($user->exists);
    }

    public function test_validate_credentials_usa_login_das_credentials(): void
    {
        $user        = new User();
        $user->login = 'login-do-usuario';
        $user->senha = md5('login-das-credentials' . $this->salt . 'secret123');

        $this->assertTrue($this->provider->validateCredentials($user, [
            'login'    => 'login-das-credentials',
            'password' => 'secret123',
        ]));
    }

    public function test_validate_credentials_usa_fallback_para_login_do_usuario(): void
    {
        $user        = new User();
        $user->login = 'fulano';
        $user->senha = md5('fulano' . $this->salt . 'secret123');

        $this->assertTrue($this->provider->validateCredentials($user, [
            'password' => 'secret123',
        ]));
    }

    public function test_validate_credentials_retorna_false_com_senha_incorreta(): void
    {
        $user        = new User();
        $user->login = 'fulano';
        $user->senha = md5('fulano' . $this->salt . 'secret123');

        $this->assertFalse($this->provider->validateCredentials($user, [
            'login'    => 'fulano',
            'password' => 'senha-errada',
        ]));
    }

    public function test_validate_credentials_retorna_false_com_login_incorreto(): void
    {
        $user        = new User();
        $user->login = 'fulano';
        $user->senha = md5('fulano' . $this->salt . 'secret123');

        $this->assertFalse($this->provider->validateCredentials($user, [
            'login'    => 'beltrano',
            'password' => 'secret123',
        ]));
    }

    public function test_validate_credentials_sem_senha_usa_string_vazia(): void
    {
        $user        = new User();
        $user->login = 'fulano';
        $user->senha = md5('fulano' . $this->salt . '');

        $this->assertTrue($this->provider->validateCredentials($user, [
            'login' => 'fulano',
        ]));
    }

    public function test_retrieve_by_credentials_loga_e_retorna_o_usuario(): void
    {
        $this->createUsuario('fulano');
        $this->createUsuario('beltrano');

        Log::spy();

        $credentials = ['login' => 'beltrano', 'password' => 'secret123'];

        $found = $this->provider->retrieveByCredentials($credentials);

        $this->assertInstanceOf(User::class, $found);
        $this->assertSame('beltrano', $found->login);

        Log::shouldHaveReceived('debug')->once()->with('Legacy Auth retrieveByCredentials', $credentials);
    }

    public function test_retrieve_by_credentials_retorna_null_quando_nao_encontra(): void
    {
        $this->createUsuario('fulano');

        Log::spy();

        $this->assertNull($this->provider->retrieveByCredentials([
            'login'    => 'inexistente',
            'password' => 'secret123',
        ]));
    }

    private function createUsuario(string $login): User
    {
        $user        = new User();
        $user->nome  = 'Usuário ' . $login;
        $user->login = $login;
        $user->email = $login . '@example.com';
        $user->senha = md5($login . $this->salt . 'secret123');

        $user->save();

        return $user;
    }
}
