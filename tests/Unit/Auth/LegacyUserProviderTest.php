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

    private string $salt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        $this->salt     = (string) env('LEGACY_PASSWORD_SALT', 'constructor-salt');
        $this->provider = new LegacyUserProvider(User::class, 'constructor-salt');
    }

    public function test_constructor_prioritizes_env_with_fallback_to_the_given_salt(): void
    {
        $property = new \ReflectionProperty(LegacyUserProvider::class, 'salt');

        $this->assertSame($this->salt, $property->getValue($this->provider));
    }

    public function test_needs_rehash_always_returns_false(): void
    {
        $this->assertFalse($this->provider->needsRehash(md5('anything')));
        $this->assertFalse($this->provider->needsRehash(''));
        $this->assertFalse($this->provider->needsRehash(password_hash('secret', PASSWORD_BCRYPT)));
    }

    public function test_update_remember_token_is_a_no_op(): void
    {
        $user                 = new User();
        $user->remember_token = 'original-token';

        $this->provider->updateRememberToken($user, 'new-token');

        $this->assertSame('original-token', $user->remember_token);
        $this->assertFalse($user->exists);
    }

    public function test_validate_credentials_uses_login_from_credentials(): void
    {
        $user        = new User();
        $user->login = 'user-login';
        $user->senha = md5('credentials-login' . $this->salt . 'secret123');

        $this->assertTrue($this->provider->validateCredentials($user, [
            'login'    => 'credentials-login',
            'password' => 'secret123',
        ]));
    }

    public function test_validate_credentials_falls_back_to_user_login(): void
    {
        $user        = new User();
        $user->login = 'johndoe';
        $user->senha = md5('johndoe' . $this->salt . 'secret123');

        $this->assertTrue($this->provider->validateCredentials($user, [
            'password' => 'secret123',
        ]));
    }

    public function test_validate_credentials_returns_false_with_incorrect_password(): void
    {
        $user        = new User();
        $user->login = 'johndoe';
        $user->senha = md5('johndoe' . $this->salt . 'secret123');

        $this->assertFalse($this->provider->validateCredentials($user, [
            'login'    => 'johndoe',
            'password' => 'wrong-password',
        ]));
    }

    public function test_validate_credentials_returns_false_with_incorrect_login(): void
    {
        $user        = new User();
        $user->login = 'johndoe';
        $user->senha = md5('johndoe' . $this->salt . 'secret123');

        $this->assertFalse($this->provider->validateCredentials($user, [
            'login'    => 'janedoe',
            'password' => 'secret123',
        ]));
    }

    public function test_validate_credentials_without_password_uses_empty_string(): void
    {
        $user        = new User();
        $user->login = 'johndoe';
        $user->senha = md5('johndoe' . $this->salt . '');

        $this->assertTrue($this->provider->validateCredentials($user, [
            'login' => 'johndoe',
        ]));
    }

    public function test_retrieve_by_credentials_logs_and_returns_the_user(): void
    {
        $this->createUser('johndoe');
        $this->createUser('janedoe');

        Log::spy();

        $credentials = ['login' => 'janedoe', 'password' => 'secret123'];

        $found = $this->provider->retrieveByCredentials($credentials);

        $this->assertInstanceOf(User::class, $found);
        $this->assertSame('janedoe', $found->login);

        Log::shouldHaveReceived('debug')->once()->with('Legacy Auth retrieveByCredentials', $credentials);
    }

    public function test_retrieve_by_credentials_returns_null_when_not_found(): void
    {
        $this->createUser('johndoe');

        Log::spy();

        $this->assertNull($this->provider->retrieveByCredentials([
            'login'    => 'nonexistent',
            'password' => 'secret123',
        ]));
    }

    private function createUser(string $login): User
    {
        $user        = new User();
        $user->nome  = 'User ' . $login;
        $user->login = $login;
        $user->email = $login . '@example.com';
        $user->senha = md5($login . $this->salt . 'secret123');

        $user->save();

        return $user;
    }
}
