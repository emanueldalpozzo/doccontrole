<?php

use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Enums\SectionType;
use App\Models\Answer;
use App\Models\Evidence;
use App\Models\Instrument;
use App\Models\Report;
use App\Models\Section;
use App\Models\SectionLock;
use App\Models\User;

test('a árvore de seções navega do neto até o eixo e do eixo até os filhos', function () {
    $axis = Section::factory()->grouping(SectionType::Axis)->create(['code' => '1', 'depth' => 0]);
    $indicator = Section::factory()->grouping(SectionType::Indicator)->childOf($axis)->create(['code' => '1.1']);
    $criterion = Section::factory()->childOf($indicator)->create(['code' => '1.1.a']);

    expect($criterion->parent->parent->is($axis))->toBeTrue()
        ->and($axis->children->pluck('code')->all())->toBe(['1.1'])
        ->and($indicator->instrument->is($axis->instrument))->toBeTrue();
});

test('os filhos de uma seção vêm na ordem do instrumento', function () {
    $axis = Section::factory()->grouping()->create(['depth' => 0]);
    Section::factory()->childOf($axis)->create(['code' => 'c', 'position' => 3]);
    Section::factory()->childOf($axis)->create(['code' => 'a', 'position' => 1]);
    Section::factory()->childOf($axis)->create(['code' => 'b', 'position' => 2]);

    expect($axis->children->pluck('code')->all())->toBe(['a', 'b', 'c']);
});

test('rootSections traz só as raízes: eixos e requisitos legais', function () {
    $instrument = Instrument::factory()->create();
    $axis = Section::factory()->grouping()->for($instrument)->create(['code' => '1', 'depth' => 0]);
    Section::factory()->childOf($axis)->create(['code' => '1.1']);
    Section::factory()->legalRequirement()->for($instrument)->create(['code' => 'RL.1']);

    expect($instrument->rootSections->pluck('code')->sort()->values()->all())->toBe(['1', 'RL.1'])
        ->and($instrument->sections)->toHaveCount(3);
});

test('só as folhas aceitam resposta (padrão Composite)', function () {
    $axis = Section::factory()->grouping()->create(['depth' => 0]);
    $leaf = Section::factory()->childOf($axis)->create();
    $legal = Section::factory()->legalRequirement()->create();

    expect($axis->acceptsAnswer())->toBeFalse()
        ->and($leaf->acceptsAnswer())->toBeTrue()
        ->and($legal->acceptsAnswer())->toBeTrue();
});

test('instrumento, relatório, resposta, bloqueio e evidência se conectam', function () {
    $evidence = Evidence::factory()->create();
    $answer = $evidence->answer;
    $report = $answer->report;
    $lock = SectionLock::factory()->for($report)->create();

    expect($report->instrument->reports->first()->is($report))->toBeTrue()
        ->and($report->answers->first()->is($answer))->toBeTrue()
        ->and($report->locks->first()->is($lock))->toBeTrue()
        ->and($answer->evidence->first()->is($evidence))->toBeTrue()
        ->and($answer->section->answers->first()->is($answer))->toBeTrue();
});

test('a resposta sempre usa uma seção do mesmo instrumento do relatório', function () {
    $answer = Answer::factory()->create();

    expect($answer->section->instrument_id)->toBe($answer->report->instrument_id);
});

test('models novos nascem com os mesmos defaults do banco', function () {
    expect((new User)->role)->toBe(Role::Collaborator)
        ->and((new Report)->status)->toBe(ReportStatus::Draft)
        ->and((new Answer)->version)->toBe(1);
});

test('bloqueio expira com o passar do tempo sem alterar o banco', function () {
    $lock = SectionLock::factory()->create(['expires_at' => now()->addMinutes(15)]);

    expect($lock->isExpired())->toBeFalse()
        ->and($lock->isHeldBy($lock->user))->toBeTrue()
        ->and($lock->isHeldBy(User::factory()->create()))->toBeFalse();

    $this->travel(16)->minutes();

    expect($lock->fresh()->isExpired())->toBeTrue();
});
