<?php

namespace App\Support\Audit;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Writes audit records with actor, time, old/new values, reason and request ID.
 * Sensitive values are redacted before they are stored.
 */
class AuditLogger
{
    /** Attributes never written to the audit log in clear text. */
    private const REDACTED = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function record(
        string $action,
        ?Model $subject = null,
        ?array $old = null,
        ?array $new = null,
        ?string $reason = null,
        ?User $actor = null,
        ?int $companyId = null,
    ): AuditLog {
        $actor ??= $this->request->user();

        return AuditLog::create([
            'company_id' => $companyId ?? $actor?->company_id ?? $this->companyOf($subject),
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'old_values' => $this->redact($old),
            'new_values' => $this->redact($new),
            'reason' => $reason,
            'request_id' => $this->request->attributes->get('request_id'),
            'ip_address' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 500),
        ]);
    }

    private function companyOf(?Model $subject): ?int
    {
        if ($subject instanceof Company) {
            return $subject->id;
        }

        return $subject && array_key_exists('company_id', $subject->getAttributes()) ? $subject->getAttribute('company_id') : null;
    }

    /**
     * Record only the attributes that changed on a model that was just saved.
     */
    public function recordChanges(string $action, Model $subject, ?string $reason = null): ?AuditLog
    {
        $changes = $subject->getChanges();
        unset($changes['updated_at']);

        if ($changes === []) {
            return null;
        }

        $old = array_intersect_key($subject->getPrevious(), $changes);

        return $this->record($action, $subject, $old, $changes, $reason);
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private function redact(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach (self::REDACTED as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '[redacted]';
            }
        }

        return $values;
    }
}
