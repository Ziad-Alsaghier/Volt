<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(fn (Model $model) => static::recordAudit($model, 'created', [], $model->getAttributes()));
        static::updated(fn (Model $model) => static::recordAudit($model, 'updated', $model->getOriginal(), $model->getChanges()));
        static::deleted(fn (Model $model) => static::recordAudit($model, 'deleted', $model->getOriginal(), []));
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    protected static function recordAudit(Model $model, string $event, array $oldValues, array $newValues): void
    {
        if (app()->runningUnitTests() && ! config('volt.audit_in_tests', true)) {
            return;
        }

        $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];
        $cleanOld = array_diff_key($oldValues, array_flip($hidden));
        $cleanNew = array_diff_key($newValues, array_flip($hidden));

        if ($event === 'updated' && empty($cleanNew)) {
            return;
        }

        try {
            AuditLog::query()->create([
                'user_id' => auth()->id(),
                'branch_id' => $model->getAttribute('branch_id') ?? auth()->user()?->branch_id,
                'event' => $event,
                'auditable_type' => $model::class,
                'auditable_id' => $model->getKey(),
                'old_values' => $cleanOld,
                'new_values' => $cleanNew,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        } catch (\Throwable) {
            // Never break core writes if audit table isn't migrated yet during bootstrap
        }
    }
}
