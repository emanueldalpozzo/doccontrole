<?php

namespace App\Http\Requests\Evidence;

use App\Models\Evidence;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreEvidenceRequest extends FormRequest
{
    /**
     * Delega ao EvidencePolicy@create, passando a Answer da rota como contexto.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', [Evidence::class, $this->route('answer')]);
    }

    /**
     * 50 MB em KB binários (1024). A string '50mb' do Laravel usa base decimal (50.000 KB).
     */
    private const int MAX_SIZE_KB = 50 * 1024;

    /**
     * File::types confere o MIME type real do conteúdo, não só a extensão do nome.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                File::types(['pdf', 'jpg', 'png', 'xlsx', 'docx'])->max(self::MAX_SIZE_KB),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.mimes' => 'A evidência deve ser PDF, JPG, PNG, XLSX ou DOCX.',
            'file.max' => 'A evidência deve ter no máximo 50 MB.',
        ];
    }
}
