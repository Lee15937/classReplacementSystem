<?php

/**
 * Student assignment or excusal on an approved replacement roster.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplacementRoster extends Model
{
    protected $fillable = [
        'replacementId',
        'studentId',
        'appealId',
        'status',
    ];

    public function replacement(): BelongsTo
    {
        return $this->belongsTo(Replacement::class, 'replacementId', 'replacementId');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'studentId', 'userId');
    }
}
