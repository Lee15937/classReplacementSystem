<?php

/**
 * Audit record for replacement appeal submission and review decisions.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplacementAppealAudit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'appealId',
        'actorId',
        'event',
        'oldStatus',
        'newStatus',
        'created_at',
    ];

    public function appeal(): BelongsTo
    {
        return $this->belongsTo(ReplacementAppeal::class, 'appealId', 'appealId');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actorId', 'userId');
    }
}
