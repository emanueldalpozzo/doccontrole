<?php

use App\Enums\Role;
use App\Models\Report;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('visitante sem token não lista relatórios', function () {
    $this->getJson(route('reports.index'))->assertUnauthorized();
});

test('qualquer papel autenticado lista os relatórios', function (Role $role) {
    Report::factory()->count(2)->create();
    Sanctum::actingAs(User::factory()->create(['role' => $role]));

    $this->getJson(route('reports.index'))
        ->assertOk()
        ->assertJsonCount(2, 'data');
})->with([
    'admin' => Role::Admin,
    'colaborador' => Role::Collaborator,
    'revisor' => Role::Reviewer,
]);

test('a listagem é paginada e traz o instrumento e o criador', function () {
    Report::factory()->count(16)->create();
    Sanctum::actingAs(User::factory()->create());

    $this->getJson(route('reports.index'))
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.total', 16)
        ->assertJsonStructure([
            'data' => [['id', 'title', 'cycle', 'status', 'deadline', 'instrument' => ['id', 'name', 'version'], 'creator' => ['id', 'name', 'role']]],
            'links',
            'meta',
        ]);
});

test('usuário autenticado vê um relatório específico', function () {
    $report = Report::factory()->create(['cycle' => '2025-2027']);
    Sanctum::actingAs(User::factory()->reviewer()->create());

    $this->getJson(route('reports.show', $report))
        ->assertOk()
        ->assertJsonPath('data.id', $report->id)
        ->assertJsonPath('data.cycle', '2025-2027')
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.instrument.id', $report->instrument_id);
});

test('relatório inexistente retorna 404', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson(route('reports.show', 999))->assertNotFound();
});
