<?php

namespace App\Http\Controllers;

use App\Concerns\DocumentValidationRules;
use App\Models\DispenseRequest;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentController extends Controller
{
    use DocumentValidationRules;

    /**
     * Enregistrer un document.
     */
    public function store(
        Request $request,
        DispenseRequest $dispenseRequest
    ): RedirectResponse {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_unless($dispenseRequest->student_id === $user->id, 403);

        abort_unless(
            in_array($dispenseRequest->status, [
                DispenseRequest::STATUS_DRAFT,
                DispenseRequest::STATUS_INCOMPLETE,
            ], true),
            403
        );

        $validated = $request->validate(
            $this->documentRules(),
            $this->documentValidationMessages()
        );

        $file = $request->file('file');

        abort_unless($file instanceof UploadedFile, 422);

        $path = $file->store('dispense-documents', 'local');

        abort_if($path === false, 500);

        try {
            DB::transaction(function () use (
                $dispenseRequest,
                $user,
                $validated,
                $path
            ) {
                $currentRequest = DispenseRequest::whereKey($dispenseRequest->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless($currentRequest->student_id === $user->id, 403);

                abort_unless(
                    in_array($currentRequest->status, [
                        DispenseRequest::STATUS_DRAFT,
                        DispenseRequest::STATUS_INCOMPLETE,
                    ], true),
                    403
                );

                $document = new Document([
                    'type' => $validated['type'],
                    'file_path' => $path,
                    'uploaded_at' => now(),
                ]);

                $currentRequest->documents()->save($document);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return redirect()->route(
            'student.dispense-requests.show',
            $dispenseRequest
        );
    }

    /**
     * Télécharger un document.
     */
    public function download(Document $document): StreamedResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $dispenseRequest = $document->dispenseRequest()->firstOrFail();

        if ($user->isStudent()) {
            abort_unless($dispenseRequest->student_id === $user->id, 403);
        } elseif ($user->isTeacher()) {
            abort_unless(
                $dispenseRequest->opinions()
                    ->where('teacher_id', $user->id)
                    ->exists(),
                403
            );

            abort_unless(
                in_array($dispenseRequest->status, [
                    DispenseRequest::STATUS_AWAITING_OPINION,
                    DispenseRequest::STATUS_AWAITING_DECISION,
                    DispenseRequest::STATUS_ACCEPTED,
                    DispenseRequest::STATUS_REFUSED,
                ], true),
                403
            );
        } elseif ($user->isCoordinator() || $user->isAdmin()) {
            abort_unless(
                $dispenseRequest->status !== DispenseRequest::STATUS_DRAFT,
                403
            );
        } else {
            abort(403);
        }

        abort_unless(
            Storage::disk('local')->exists($document->file_path),
            404
        );

        return Storage::disk('local')->download($document->file_path);
    }

    /**
     * Supprimer un document.
     */
    public function destroy(Document $document): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        $path = DB::transaction(function () use ($document, $user) {
            $dispenseRequest = $document->dispenseRequest()
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($dispenseRequest->student_id === $user->id, 403);

            abort_unless(
                in_array($dispenseRequest->status, [
                    DispenseRequest::STATUS_DRAFT,
                    DispenseRequest::STATUS_INCOMPLETE,
                ], true),
                403
            );

            $currentDocument = $dispenseRequest->documents()
                ->whereKey($document->id)
                ->firstOrFail();

            $path = $currentDocument->file_path;

            $currentDocument->delete();

            return $path;
        });

        try {
            if (! Storage::disk('local')->delete($path)) {
                logger()->warning(
                    'Impossible de supprimer le fichier du document.',
                    [
                        'document_id' => $document->id,
                        'path' => $path,
                    ]
                );
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()->route(
            'student.dispense-requests.show',
            $document->dispense_request_id
        );
    }
}
