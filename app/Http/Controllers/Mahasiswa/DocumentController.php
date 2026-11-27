<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StoreDocumentRequest;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['q', 'course_id', 'type']);

        $documents = $user->documents()
            ->with('course')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$term}%")
                ->orWhere('original_name', 'like', "%{$term}%")))
            ->when($filters['course_id'] ?? null, fn ($q, $id) => $q->where('course_id', $id))
            ->when(DocumentType::tryFrom($filters['type'] ?? ''), fn ($q, $type) => $q->where('type', $type))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('mahasiswa.documents.index', [
            'documents' => $documents,
            'courses' => $user->courses()->orderBy('name')->get(),
            'types' => DocumentType::cases(),
            'filters' => $filters,
            'hasAny' => $user->documents()->exists(),
            'processingCount' => $user->documents()->whereIn('status', [DocumentStatus::Menunggu, DocumentStatus::Diproses])->count(),
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        // TODO: implementasi
        //  - simpan file: $request->file('file')->store("documents/{$userId}", 'local')
        //  - buat Document (status menunggu, size, original_name)
        //  - ProcessDocumentJob::dispatch($document)
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function show(Document $document): View
    {
        Gate::authorize('view', $document);

        $document->load(['course', 'tasks']);

        return view('mahasiswa.documents.show', [
            'document' => $document,
            'fileExists' => Storage::disk('local')->exists($document->file_path),
        ]);
    }

    public function download(Document $document): StreamedResponse|RedirectResponse
    {
        Gate::authorize('view', $document);

        if (! Storage::disk('local')->exists($document->file_path)) {
            return back()->with('error', 'File tidak ditemukan di penyimpanan (data contoh tidak memiliki file asli).');
        }

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function destroy(Document $document): RedirectResponse
    {
        Gate::authorize('delete', $document);

        // TODO: implementasi
        //  - AiServiceInterface::deleteDocument($document->id) (tangani AiServiceException)
        //  - hapus file dari storage, lalu $document->delete()
        return back()->with('info', 'Fitur akan segera tersedia.');
    }
}
