<?php

use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\Answer;
use App\Models\Evidence;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('local');

    $this->answer = Answer::factory()->create();
    $this->pdf = UploadedFile::fake()->create('ata-reuniao.pdf', 500, 'application/pdf');
});

test('visitante sem token não anexa evidência', function () {
    $this->postJson(route('answers.evidence.store', $this->answer), ['file' => $this->pdf])
        ->assertUnauthorized();

    Storage::disk('local')->assertDirectoryEmpty('/');
});

test('admin e colaborador anexam evidência no disco privado', function (Role $role) {
    $user = User::factory()->create(['role' => $role]);
    Sanctum::actingAs($user);

    $response = $this->postJson(route('answers.evidence.store', $this->answer), ['file' => $this->pdf])
        ->assertCreated()
        ->assertJsonPath('data.original_name', 'ata-reuniao.pdf')
        ->assertJsonPath('data.mime_type', 'application/pdf')
        ->assertJsonPath('data.uploader.id', $user->id)
        ->assertJsonMissingPath('data.path');

    $evidence = Evidence::sole();
    Storage::disk('local')->assertExists($evidence->path);
    expect($evidence->answer_id)->toBe($this->answer->id)
        ->and($evidence->uploaded_by)->toBe($user->id)
        ->and($response->json('data.download_url'))->toBe(route('evidence.download', $evidence));
})->with([
    'admin' => Role::Admin,
    'colaborador' => Role::Collaborator,
]);

test('revisor não anexa evidência', function () {
    Sanctum::actingAs(User::factory()->reviewer()->create());

    $this->postJson(route('answers.evidence.store', $this->answer), ['file' => $this->pdf])
        ->assertForbidden();

    expect(Evidence::count())->toBe(0);
    Storage::disk('local')->assertDirectoryEmpty('/');
});

test('relatório finalizado não aceita novas evidências', function () {
    $this->answer->report->update(['status' => ReportStatus::Finished]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson(route('answers.evidence.store', $this->answer), ['file' => $this->pdf])
        ->assertForbidden();

    Storage::disk('local')->assertDirectoryEmpty('/');
});

test('aceita arquivo de exatamente 50 MB', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $file = UploadedFile::fake()->create('planilha.pdf', 50 * 1024, 'application/pdf');

    $this->postJson(route('answers.evidence.store', $this->answer), ['file' => $file])
        ->assertCreated();
});

test('rejeita arquivos inválidos', function (?UploadedFile $file, string $message) {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson(route('answers.evidence.store', $this->answer), ['file' => $file])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file' => $message]);

    Storage::disk('local')->assertDirectoryEmpty('/');
})->with([
    'sem arquivo' => fn () => [null, 'The file field is required.'],
    'tipo não permitido' => fn () => [UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload'), 'A evidência deve ser PDF, JPG, PNG, XLSX ou DOCX.'],
    'pdf disfarçado' => fn () => [UploadedFile::fake()->create('relatorio.pdf', 10, 'text/plain'), 'A evidência deve ser PDF, JPG, PNG, XLSX ou DOCX.'],
    'acima de 50 MB' => fn () => [UploadedFile::fake()->create('grande.pdf', 50 * 1024 + 1, 'application/pdf'), 'A evidência deve ter no máximo 50 MB.'],
]);

test('resposta inexistente retorna 404', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson(route('answers.evidence.store', 999), ['file' => $this->pdf])
        ->assertNotFound();
});

test('usuário autenticado baixa a evidência com o nome original', function () {
    $evidence = Evidence::factory()->create(['original_name' => 'ata-reuniao.pdf']);
    Storage::disk('local')->put($evidence->path, 'conteúdo');
    Sanctum::actingAs(User::factory()->reviewer()->create());

    $this->get(route('evidence.download', $evidence))
        ->assertOk()
        ->assertDownload('ata-reuniao.pdf');
});

test('visitante sem token não baixa evidência', function () {
    $evidence = Evidence::factory()->create();

    $this->getJson(route('evidence.download', $evidence))->assertUnauthorized();
});
