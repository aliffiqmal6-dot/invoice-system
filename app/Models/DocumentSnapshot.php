<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Frozen content of an issued document. Append-only (database trigger). */
class DocumentSnapshot extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'created_at' => 'immutable_datetime', 'version' => 'integer'];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return HasOne<DocumentFile, $this> */
    public function file(): HasOne
    {
        return $this->hasOne(DocumentFile::class);
    }
}
