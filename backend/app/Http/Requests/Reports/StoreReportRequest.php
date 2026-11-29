<?php

namespace App\Http\Requests\Reports;

use App\Models\Report;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    /**
     * Delega a decisão para o ReportPolicy@create.
     * Roda ANTES de rules(): quem não pode criar recebe 403 sem nem ser validado.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Report::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * created_by e status ficam de fora de propósito: o autor vem do token
     * e todo relatório nasce como rascunho (default da migration).
     * O unique de cycle espelha o índice composto unique(['instrument_id', 'cycle']).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'instrument_id' => ['required', 'integer', 'exists:instruments,id'],
            'title' => ['required', 'string', 'max:255'],
            'cycle' => [
                'required',
                'string',
                'regex:/^\d{4}-\d{4}$/',
                Rule::unique('reports')->where(
                    fn (Builder $query) => $query->where('instrument_id', $this->integer('instrument_id'))
                ),
            ],
            'deadline' => ['nullable', 'date', 'after:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cycle.regex' => 'O ciclo deve seguir o formato AAAA-AAAA (ex.: 2024-2026).',
            'cycle.unique' => 'Já existe um relatório deste instrumento para este ciclo.',
        ];
    }
}
