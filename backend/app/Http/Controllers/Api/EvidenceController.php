<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evidence\StoreEvidenceRequest;
use App\Http\Resources\EvidenceResource;
use App\Models\Answer;
use App\Models\Evidence;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceController extends Controller
{
    /**
     * Anexa um arquivo a uma resposta. O arquivo vai para o disco privado;
     * o banco guarda só os metadados e o caminho.
     */
    public function store(StoreEvidenceRequest $request, Answer $answer): EvidenceResource
    {
        $file = $request->file('file');

        $evidence = $answer->evidence()->create([
            'uploaded_by' => $request->user()->id,
            'path' => $file->store("evidence/report-{$answer->report_id}", 'local'),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        return EvidenceResource::make($evidence->load('uploader'));
    }

    /**
     * Entrega o arquivo com o nome original, passando pela Policy (o disco não é público).
     */
    public function download(Evidence $evidence): StreamedResponse
    {
        Gate::authorize('view', $evidence);

        return Storage::disk('local')->download($evidence->path, $evidence->original_name);
    }
}
