<?php

/**
 * Eloquent Model: ReplacementAppeal (RA0001 format)
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 *
 * @coauthor Ko Soon Lee (25WMR12907) - Shared ORM relationship setup
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplacementAppeal extends Model
{
    use HasFactory;

    protected $table = 'replacement_appeals';

    protected $primaryKey = 'appealId';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'appealId',
        'replacementId',
        'studentId',
        'reason',
        'appealType',
        'evidencePath',
        'status',
        'adminRemarks',
        'reviewedBy',
    ];

    public function replacement(): BelongsTo
    {
        return $this->belongsTo(Replacement::class, 'replacementId', 'replacementId');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'studentId', 'userId');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewedBy', 'userId');
    }
}
