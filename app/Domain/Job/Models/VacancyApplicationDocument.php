<?php

namespace App\Domain\Job\Models;

use App\Domain\Job\Enums\ApplicationDocumentStatus;
use App\Domain\Job\Enums\ApplicationDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A document the carrier asked of one applicant; the uploaded file is a driver_files row.
 */
class VacancyApplicationDocument extends Model
{
    protected $fillable = [
        'vacancy_application_id',
        'type',
        'driver_file_id',
        'status',
        'comment',
        'uploaded_at',
        'reviewed_at',
    ];

    protected $casts = [
        'type' => ApplicationDocumentType::class,
        'status' => ApplicationDocumentStatus::class,
        'uploaded_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(VacancyApplication::class, 'vacancy_application_id');
    }

}
