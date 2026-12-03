<?php

namespace App\Http\Controllers;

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
    public function store(Request $request, DispenseRequest $dispenseRequest): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        abort_unless($dispenseRequest->student_id === $user->id, 403);

        abort_unless(in_array($dispenseRequest->status, [
            DispenseRequest::STATUS_DRAFT,
            DispenseRequest::STATUS_INCOMPLETE,
        ], true), 403);

        $validated = $request->validate([
            'type' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $file = $request->file('file');

        abort_unless($file instanceof UploadedFile, 422);

        $path = $file->store('dispense-documents', 'local');

        abort_if($path === false, 500);

        try {
            DB::transaction(function () use ($dispenseRequest, $validated, $path, $user) {
                $currentRequest = DispenseRequest::whereKey($dispenseRequest->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless($currentRequest->student_id === $user->id, 403);

                abort_unless(in_array($currentRequest->status, [
                    DispenseRequest::STATUS_DRAFT,
                    DispenseRequest::STATUS_INCOMPLETE,
                ], true), 403);

                $document = new Document([
                    'type' => $validated['type'],
                    'file_path' => $path,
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

    public function download(Document $document): StreamedResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $dispenseRequest = $document->dispenseRequest()->firstOrFail();

        if ($user->isStudent()) {
            abort_unless(
                $dispenseRequest->student_id === $user->id,
                403
            );
        } elseif ($user->isTeacher()) {
            abort_unless(
                $dispenseRequest->opinions()
                    ->where('teacher_id', $user->id)
                    ->exists(),
                403
            );

            abort_unless(in_array($dispenseRequest->status, [
                DispenseRequest::STATUS_AWAITING_OPINION,
                DispenseRequest::STATUS_AWAITING_DECISION,
                DispenseRequest::STATUS_ACCEPTED,
                DispenseRequest::STATUS_REFUSED,
            ], true), 403);
        } elseif ($user->isCoordinator()) {
            abort_if(
                $dispenseRequest->status === DispenseRequest::STATUS_DRAFT,
                403
            );
        } else {
            abort(403);
        }

        if (Storage::disk('local')->exists($document->file_path)) {
            return Storage::disk('local')->download($document->file_path);
        }

        abort_unless(Storage::disk('public')->exists($document->file_path), 404);

        return Storage::disk('public')->download($document->file_path);
    }

    public function destroy(Document $document): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        $path = DB::transaction(function () use ($document, $user): string {
            $dispenseRequest = $document->dispenseRequest()
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($dispenseRequest->student_id === $user->id, 403);

            abort_unless(in_array($dispenseRequest->status, [
                DispenseRequest::STATUS_DRAFT,
                DispenseRequest::STATUS_INCOMPLETE,
            ], true), 403);

            $currentDocument = $dispenseRequest->documents()
                ->whereKey($document->id)
                ->firstOrFail();

            $path = $currentDocument->file_path;

            $currentDocument->delete();

            return $path;
        });

        try {
            if (! Storage::disk('local')->delete($path)) {
                logger()->warning('Échec de suppression du fichier.', [
                    'path' => $path,
                ]);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()->route(
            'dispense-requests.show',
            $document->dispense_request_id
        );
    }
}
