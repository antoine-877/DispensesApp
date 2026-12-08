<?php

namespace App\Http\Controllers;

use App\Concerns\DispenseRequestOpinionValidationRules;
use App\Models\DispenseRequest;
use App\Models\DispenseRequestOpinion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DispenseRequestOpinionController extends Controller
{
    use DispenseRequestOpinionValidationRules;

    public function update(Request $request, DispenseRequestOpinion $opinion): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->isTeacher(), 403);

        abort_unless($opinion->teacher_id === $user->id, 403);

        $validated = $request->validate(
            $this->dispenseRequestOpinionUpdateRules(),
            $this->opinionValidationMessages()
        );

        DB::transaction(function () use ($opinion, $validated, $user) {
            $dispenseRequest = DispenseRequest::whereKey($opinion->dispense_request_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $dispenseRequest->status === DispenseRequest::STATUS_AWAITING_OPINION,
                403
            );

            $updated = DispenseRequestOpinion::whereKey($opinion->id)
                ->where('teacher_id', $user->id)
                ->whereNull('opinion_given_at')
                ->update([
                    'opinion_type' => $validated['opinion_type'],
                    'opinion_comment' => $validated['opinion_comment'],
                    'opinion_given_at' => now(),
                ]);

            abort_unless($updated === 1, 403);

            $pendingOpinions = $dispenseRequest->opinions()
                ->where(function ($query) {
                    $query->whereNull('opinion_given_at')
                        ->orWhereNull('opinion_type');
                })
                ->exists();

            if (! $pendingOpinions) {
                $dispenseRequest->forceFill([
                    'status' => DispenseRequest::STATUS_AWAITING_DECISION,
                ])->save();
            }
        });

        return redirect('/teacher/dispense-requests/'.$opinion->dispense_request_id)
            ->with('success', 'Votre avis a bien été transmis. La demande a été traitée.');
    }
}
