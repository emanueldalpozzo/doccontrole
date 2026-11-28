<?php

use App\Enums\Role;
use App\Models\Instrument;
use App\Models\Report;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->instrument = Instrument::factory()->create();

    $this->payload = [
        'instrument_id' => $this->instrument->id,
        'title' => 'Relatório CPA 2024-2026',
        'cycle' => '2024-2026',
        'deadline' => now()->addMonth()->toDateString(),
    ];
});

test('visitante sem token não cria relatório', function () {
    $this->postJson(route('reports.store'), $this->payload)->assertUnauthorized();

    expect(Report::count())->toBe(0);
});

test('admin cria relatório como rascunho e vira o autor', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $this->postJson(route('reports.store'), $this->payload)
        ->assertCreated()
        ->assertJsonPath('data.title', 'Relatório CPA 2024-2026')
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.instrument.id', $this->instrument->id)
        ->assertJsonPath('data.creator.id', $admin->id);

    $this->assertDatabaseHas('reports', [
        'instrument_id' => $this->instrument->id,
        'cycle' => '2024-2026',
        'created_by' => $admin->id,
    ]);
});

test('apenas admin pode criar relatório', function (Role $role) {
    Sanctum::actingAs(User::factory()->create(['role' => $role]));

    $this->postJson(route('reports.store'), $this->payload)->assertForbidden();

    expect(Report::count())->toBe(0);
})->with([
    'colaborador' => Role::Collaborator,
    'revisor' => Role::Reviewer,
]);

test('autorização roda antes da validação', function () {
    Sanctum::actingAs(User::factory()->reviewer()->create());

    $this->postJson(route('reports.store'), [])
        ->assertForbidden()
        ->assertJsonMissingPath('errors');
});

test('cliente não consegue forjar status nem autor', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $this->postJson(route('reports.store'), [
        ...$this->payload,
        'status' => 'finished',
        'created_by' => $other->id,
    ])->assertCreated();

    $report = Report::sole();
    expect($report->status->value)->toBe('draft')
        ->and($report->created_by)->toBe($admin->id);
});

test('não permite dois relatórios do mesmo instrumento no mesmo ciclo', function () {
    Report::factory()->create([
        'instrument_id' => $this->instrument->id,
        'cycle' => '2024-2026',
    ]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson(route('reports.store'), $this->payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cycle' => 'Já existe um relatório deste instrumento para este ciclo.']);
});

test('o mesmo ciclo é permitido para outro instrumento', function () {
    Report::factory()->create(['cycle' => '2024-2026']);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson(route('reports.store'), $this->payload)->assertCreated();
});

test('rejeita dados inválidos', function (array $overrides, string $field) {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson(route('reports.store'), [...$this->payload, ...$overrides])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'título ausente' => [['title' => ''], 'title'],
    'instrumento inexistente' => [['instrument_id' => 999], 'instrument_id'],
    'ciclo fora do formato' => [['cycle' => '2024'], 'cycle'],
    'prazo no passado' => [['deadline' => '2020-01-01'], 'deadline'],
]);
