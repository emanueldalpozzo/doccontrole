<?php

use App\Enums\SectionType;
use App\Models\Answer;
use App\Models\Evidence;
use App\Models\Instrument;
use App\Models\Report;
use App\Models\Section;
use App\Models\SectionLock;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

test('não é possível referenciar um usuário inexistente', function () {
    expect(fn () => Instrument::create([
        'name' => 'Instrumento X',
        'version' => '1',
        'created_by' => 999,
    ]))->toThrow(QueryException::class);
});

test('apagar um eixo apaga toda a sua subárvore em cascata', function () {
    $axis = Section::factory()->grouping(SectionType::Axis)->create(['depth' => 0]);
    $indicator = Section::factory()->grouping(SectionType::Indicator)->childOf($axis)->create();
    Section::factory()->childOf($indicator)->create();

    $axis->delete();

    $this->assertDatabaseCount('sections', 0);
});

test('instrumento com relatórios não pode ser apagado', function () {
    $report = Report::factory()->create();

    expect(fn () => $report->instrument->delete())->toThrow(QueryException::class);

    $this->assertModelExists($report->instrument);
});

test('instrumento sem relatórios é apagado junto com suas seções', function () {
    $instrument = Instrument::factory()->create();
    Section::factory()->count(3)->for($instrument)->create();

    $instrument->delete();

    $this->assertModelMissing($instrument);
    $this->assertDatabaseCount('sections', 0);
});

test('não existem duas respostas para a mesma seção do mesmo relatório', function () {
    $answer = Answer::factory()->create();

    expect(fn () => Answer::factory()->create([
        'report_id' => $answer->report_id,
        'section_id' => $answer->section_id,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('não existem dois bloqueios para a mesma seção do mesmo relatório', function () {
    $lock = SectionLock::factory()->create();

    expect(fn () => SectionLock::factory()->create([
        'report_id' => $lock->report_id,
        'section_id' => $lock->section_id,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('não é possível importar a mesma versão de um instrumento duas vezes', function () {
    $instrument = Instrument::factory()->create();

    expect(fn () => Instrument::factory()->create([
        'name' => $instrument->name,
        'version' => $instrument->version,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('apagar um relatório apaga respostas e evidências, mas preserva a estrutura do instrumento', function () {
    $evidence = Evidence::factory()->create();
    $report = $evidence->answer->report;
    $instrument = $report->instrument;

    $report->delete();

    $this->assertDatabaseCount('answers', 0);
    $this->assertDatabaseCount('evidence', 0);
    $this->assertModelExists($instrument);
    $this->assertDatabaseCount('sections', 1);
});

test('usuário que editou respostas não pode ser apagado', function () {
    $answer = Answer::factory()->create();

    expect(fn () => $answer->editor->delete())->toThrow(QueryException::class);
});

test('apagar um usuário libera os bloqueios que ele detinha', function () {
    $user = User::factory()->create();
    SectionLock::factory()->for($user)->create();

    $user->delete();

    $this->assertDatabaseCount('section_locks', 0);
});
