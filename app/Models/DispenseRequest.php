<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property int $course_id
 * @property string $status
 * @property string $basis
 * @property string|null $incomplete_reason
 * @property Carbon|null $submitted_at
 * @property Carbon|null $completed_at
 * @property string|null $decision_reason
 * @property Carbon|null $decided_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'course_id',
    'basis',
])]
class DispenseRequest extends Model
{
    // Statuts

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';                 // envoyée ou renvoyée à la coordinatrice

    public const STATUS_INCOMPLETE = 'incomplete';

    public const STATUS_AWAITING_OPINION = 'awaiting_opinion';

    public const STATUS_AWAITING_DECISION = 'awaiting_decision';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REFUSED = 'refused';

    // Types d'avis des professeurs
    public const OPINION_FAVORABLE = 'favorable';

    public const OPINION_UNFAVORABLE = 'unfavorable';

    public const OPINION_CONDITIONAL = 'conditional';

    /**
     * Conversion des attributs.
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * Étudiant qui a introduit la demande.
     *
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * Cours concerné par la demande.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Avis demandés aux professeurs du cours.
     *
     * @return HasMany<DispenseRequestOpinion, $this>
     */
    public function opinions(): HasMany
    {
        return $this->hasMany(DispenseRequestOpinion::class);
    }

    /**
     * Documents joints à la demande.
     *
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}
