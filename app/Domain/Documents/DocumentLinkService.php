<?php

namespace App\Domain\Documents;

use App\Models\DeliveryLog;
use App\Models\DocumentLink;
use App\Models\SalesDocument;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Str;

/**
 * Client links: random, unguessable, expiring and revocable. Only the SHA-256 of the token is stored,
 * so a database leak does not reveal working links.
 */
final class DocumentLinkService
{
    public const DEFAULT_DAYS = 7;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{link: DocumentLink, token: string, url: string}
     */
    public function create(SalesDocument $document, User $actor, int $days = self::DEFAULT_DAYS): array
    {
        $token = Str::random(48);

        $link = DocumentLink::create([
            'company_id' => $document->company_id,
            'documentable_type' => $document->docType(),
            'documentable_id' => $document->id,
            'token_hash' => self::hash($token),
            'expires_at' => now()->addDays($days),
            'created_by' => $actor->id,
        ]);

        $this->audit->record('document.link_created', $document, null, ['link_id' => $link->id, 'expires_at' => $link->expires_at->toIso8601String()]);

        return ['link' => $link, 'token' => $token, 'url' => route('public.document', $token)];
    }

    public function revoke(DocumentLink $link, User $actor, ?string $reason = null): void
    {
        if ($link->revoked_at !== null) {
            return;
        }

        $link->forceFill(['revoked_at' => now(), 'revoked_by' => $actor->id])->save();
        $this->audit->record('document.link_revoked', $link->documentable, null, ['link_id' => $link->id], $reason);
    }

    public function revokeAll(SalesDocument $document, User $actor, string $reason): void
    {
        foreach ($document->links()->whereNull('revoked_at')->get() as $link) {
            $this->revoke($link, $actor, $reason);
        }
    }

    /** A usable link for this token, or null when unknown, expired or revoked. */
    public function resolve(string $token): ?DocumentLink
    {
        if (strlen($token) !== 48 || ! ctype_alnum($token)) {
            return null;
        }

        $link = DocumentLink::where('token_hash', self::hash($token))->first();

        return $link?->isUsable() ? $link : null;
    }

    public function recordView(DocumentLink $link): void
    {
        $link->forceFill(['view_count' => $link->view_count + 1, 'last_viewed_at' => now()])->save();

        DeliveryLog::create([
            'company_id' => $link->company_id,
            'documentable_type' => $link->documentable_type,
            'documentable_id' => $link->documentable_id,
            'channel' => 'client_view',
            'status' => 'opened',
            'document_link_id' => $link->id,
        ]);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
