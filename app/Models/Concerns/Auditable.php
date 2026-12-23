<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($m) => $m->writeAudit('created', null, $m->getAttributes()));

        static::updated(function ($m) {
            $changes = $m->getChanges();
            unset($changes['updated_at']);

            if ($changes === []) {
                return;
            }

            $m->writeAudit('updated', array_intersect_key($m->getOriginal(), $changes), $changes);
        });

        static::deleted(function ($m) {
            $force = method_exists($m, 'isForceDeleting') && $m->isForceDeleting();
            $m->writeAudit($force ? 'force_deleted' : 'deleted', $m->getOriginal(), null);
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($m) => $m->writeAudit('restored', null, null));
        }
    }

    protected function writeAudit(string $event, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'user_id'        => auth()->id(),
            'event'          => $event,
            'auditable_type' => static::class,
            'auditable_id'   => $this->getKey(),
            'old_values'     => $old,
            'new_values'     => $new,
        ]);
    }
}