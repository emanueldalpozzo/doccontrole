<?php

use App\Models\User;

test('usuário consegue se registrar e recebe um token', function () {
    $response = $this->postJson(route('auth.register'), [
        'name' => 'Maria Silva',
        'email' => 'maria@ifsc.edu.br',
        'password' => 'senha-segura-123',
        'password_confirmation' => 'senha-segura-123',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.email', 'maria@ifsc.edu.br')
        ->assertJsonPath('user.role', 'collaborator')
        ->assertJsonStructure(['user' => ['id', 'name', 'email', 'role'], 'token']);

    $this->assertDatabaseHas('users', ['email' => 'maria@ifsc.edu.br', 'role' => 'collaborator']);
});

test('registro ignora tentativa de se cadastrar como admin', function () {
    $this->postJson(route('auth.register'), [
        'name' => 'Espertinho',
        'email' => 'espertinho@ifsc.edu.br',
        'password' => 'senha-segura-123',
        'password_confirmation' => 'senha-segura-123',
        'role' => 'admin',
    ])->assertCreated()->assertJsonPath('user.role', 'collaborator');
});

test('registro com e-mail já cadastrado é rejeitado', function () {
    User::factory()->create(['email' => 'maria@ifsc.edu.br']);

    $response = $this->postJson(route('auth.register'), [
        'name' => 'Outra Maria',
        'email' => 'maria@ifsc.edu.br',
        'password' => 'senha-segura-123',
        'password_confirmation' => 'senha-segura-123',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('usuário consegue logar com credenciais corretas', function () {
    $user = User::factory()->create(['password' => 'senha-segura-123']);

    $response = $this->postJson(route('auth.login'), [
        'email' => $user->email,
        'password' => 'senha-segura-123',
        'device_name' => 'Pest',
    ]);

    $response->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonStructure(['user', 'token']);

    expect($user->tokens()->first()->name)->toBe('Pest');
});

test('login com senha errada é rejeitado com mensagem genérica', function () {
    $user = User::factory()->create(['password' => 'senha-segura-123']);

    $response = $this->postJson(route('auth.login'), [
        'email' => $user->email,
        'password' => 'senha-errada',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'Credenciais inválidas.']);

    expect($user->tokens()->count())->toBe(0);
});

test('login com e-mail inexistente recebe a mesma mensagem genérica', function () {
    $response = $this->postJson(route('auth.login'), [
        'email' => 'ninguem@ifsc.edu.br',
        'password' => 'qualquer-senha',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'Credenciais inválidas.']);
});

test('rota protegida sem token retorna 401', function () {
    $this->getJson(route('auth.me'))->assertUnauthorized();
});

test('rota protegida com token retorna o usuário autenticado', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->withToken($token)
        ->getJson(route('auth.me'))
        ->assertOk()
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonMissingPath('data.password');
});

test('logout revoga o token usado na requisição', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->withToken($token)
        ->postJson(route('auth.logout'))
        ->assertOk();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('token expirado é recusado', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->travel(config('sanctum.expiration') + 1)->minutes();

    $this->withToken($token)
        ->getJson(route('auth.me'))
        ->assertUnauthorized();
});
