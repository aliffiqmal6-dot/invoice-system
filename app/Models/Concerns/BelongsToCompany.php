<?php

namespace App\Models\Concerns;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Company isolation. Route model binding only finds records of the signed-in user's
 * company, so another company's record answers 404, never 403.
 */
trait BelongsToCompany
{
    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeForCompany(Builder $query, int $companyId): void
    {
        $query->where($this->getTable().'.company_id', $companyId);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $companyId = auth()->user()?->company_id;
        abort_if($companyId === null, 404);

        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->where($this->getTable().'.company_id', $companyId)
            ->firstOrFail();
    }
}
