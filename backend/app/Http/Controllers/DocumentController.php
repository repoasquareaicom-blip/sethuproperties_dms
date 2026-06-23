<?php
namespace App\Http\Controllers;

use App\Models\{Document, DocumentComment, DocumentVersion, Folder};
use App\Services\AiInsightService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function folders(Request $r)
    {
        return Folder::with(['children','documents.uploader','documents.latestComment.user'])
            ->when($r->project_id, fn($q) => $q->where('project_id', $r->project_id))
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();
    }

    public function createFolder(Request $r)
    {
        $data = $r->validate([
            'project_id' => 'nullable|exists:projects,id',
            'parent_id' => 'nullable|exists:folders,id',
            'name' => 'required|string|max:120',
        ]);

        $folder = Folder::create([
            ...$data,
            'created_by' => $r->user()->id,
        ]);
        $folder->update(['path_cache' => $this->buildPath($folder)]);
        Storage::disk('public')->makeDirectory($this->storageDirectory($folder));

        return $folder->load(['children','documents']);
    }

    public function index(Request $r)
    {
        return Document::with(['uploader','folder','latestComment.user','comments.user','versions.uploader'])
            ->when($r->project_id, fn($q) => $q->where('project_id', $r->project_id))
            ->when($r->folder_id !== null, fn($q) => $q->where('folder_id', $r->folder_id))
            ->when($r->status, fn($q) => $q->where('status', $r->status))
            ->latest()
            ->get();
    }

    public function store(Request $r)
    {
        $r->validate([
            'files' => 'nullable|array|min:1',
            'files.*' => 'file|max:102400',
            'file' => 'nullable|file|max:102400',
            'project_id' => 'nullable|exists:projects,id',
            'folder_id' => 'nullable|exists:folders,id',
            'project_module_id' => 'nullable|exists:project_modules,id',
            'sub_module_id' => 'nullable|exists:sub_modules,id',
            'comment' => 'nullable|string|max:5000',
        ]);

        $files = $r->file('files', []);
        if ($r->hasFile('file')) {
            $files[] = $r->file('file');
        }
        if (empty($files)) {
            throw ValidationException::withMessages(['files' => 'Select at least one document to upload.']);
        }

        $folder = $r->folder_id ? Folder::find($r->folder_id) : null;
        $directory = $this->storageDirectory($folder);
        Storage::disk('public')->makeDirectory($directory);

        $created = [];
        foreach ($files as $file) {
            $path = $file->store($directory, 'public');
            $document = Document::create([
                'project_id' => $r->project_id,
                'folder_id' => $r->folder_id,
                'project_module_id' => $r->project_module_id,
                'sub_module_id' => $r->sub_module_id,
                'title' => $file->getClientOriginalName(),
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'status' => 'active',
                'version_number' => 1,
                'uploaded_by' => $r->user()->id,
            ]);

            DocumentVersion::create([
                'document_id' => $document->id,
                'version_number' => 1,
                'original_name' => $document->original_name,
                'path' => $document->path,
                'mime' => $document->mime,
                'size' => $document->size,
                'uploaded_by' => $r->user()->id,
            ]);

            if ($r->filled('comment')) {
                DocumentComment::create([
                    'document_id' => $document->id,
                    'user_id' => $r->user()->id,
                    'body' => $r->comment,
                ]);
            }
            $created[] = $document->load(['uploader','folder','latestComment.user','comments.user','versions.uploader']);
        }
        return $created;
    }

    public function show(Document $document)
    {
        return $document->load(['uploader','folder','latestComment.user','comments.user','versions.uploader']);
    }

    public function aiSummary(Document $document, AiInsightService $ai)
    {
        try {
            return $ai->summarizeDocument($document);
        } catch (\Throwable $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }
    }

    public function replace(Request $r, Document $document)
    {
        $data = $r->validate([
            'file' => 'required|file|max:102400',
            'comment' => 'nullable|string|max:5000',
        ]);

        $folder = $document->folder;
        $directory = $this->storageDirectory($folder);
        Storage::disk('public')->makeDirectory($directory);

        $file = $data['file'];
        $path = $file->store($directory, 'public');
        $version = ((int) $document->version_number) + 1;

        $document->update([
            'title' => $file->getClientOriginalName(),
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'version_number' => $version,
            'uploaded_by' => $r->user()->id,
        ]);

        DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => $version,
            'original_name' => $document->original_name,
            'path' => $document->path,
            'mime' => $document->mime,
            'size' => $document->size,
            'uploaded_by' => $r->user()->id,
        ]);

        if ($r->filled('comment')) {
            DocumentComment::create([
                'document_id' => $document->id,
                'user_id' => $r->user()->id,
                'body' => $r->comment,
            ]);
        }

        return $document->load(['uploader','folder','latestComment.user','comments.user','versions.uploader']);
    }

    public function view(Request $r, Document $document): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($document->path), 404);
        return Storage::disk('public')->response($document->path, $document->original_name, [
            'Content-Type' => $document->mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$document->original_name.'"',
        ]);
    }

    public function download(Document $document): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($document->path), 404);
        return Storage::disk('public')->download($document->path, $document->original_name);
    }

    public function comment(Request $r, Document $document)
    {
        $data = $r->validate(['body' => 'required|string|max:5000']);
        return DocumentComment::create([
            'document_id' => $document->id,
            'user_id' => $r->user()->id,
            'body' => $data['body'],
        ])->load('user');
    }

    public function archive(Document $document)
    {
        $document->update(['status' => 'archived']);
        return $document->load(['uploader','folder','latestComment.user']);
    }

    public function restore(Document $document)
    {
        $document->update(['status' => 'active']);
        return $document->load(['uploader','folder','latestComment.user']);
    }

    public function delete(Document $document)
    {
        $document->delete();
        return ['message' => 'Document deleted'];
    }

    private function buildPath(Folder $folder): string
    {
        $parts = [$folder->name];
        $current = $folder->parent;
        while ($current) {
            array_unshift($parts, $current->name);
            $current = $current->parent;
        }
        return implode('/', $parts);
    }

    private function storageDirectory(?Folder $folder): string
    {
        if (! $folder) {
            return 'documents/root';
        }

        $path = $folder->path_cache ?: $this->buildPath($folder);
        $segments = array_filter(explode('/', $path));
        $safeSegments = array_map(fn ($segment) => Str::slug($segment) ?: 'folder', $segments);

        return 'documents/'.implode('/', $safeSegments);
    }
}
