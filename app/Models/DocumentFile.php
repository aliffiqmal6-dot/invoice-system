<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A rendered PDF of a snapshot, on the private disk. Append-only (database trigger). */
class DocumentFile extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<DocumentSnapshot, $this> */
    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(DocumentSnapshot::class, 'document_snapshot_id');
    }
}
