<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class VoltDataScope
{
    /**
     * Strictly scope an Eloquent query according to the user's effective scope for a module:
     * 'all'    -> no filter
     * 'branch' -> user's branch_id only (fail-closed if user has no branch_id)
     * 'own'    -> user's branch_id (if set) AND record owned by user via any of $ownerColumns
     * 'none'   -> 1 = 0 (fail-closed)
     *
     * @param  list<string>  $ownerColumns
     */
    public static function apply(
        Builder $query,
        string $module,
        array $ownerColumns = [],
        bool $hasBranchColumn = true,
        ?User $user = null,
    ): Builder {
        $user ??= auth()->user();

        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        $scope = $user->resolveModuleScope($module);

        if ($scope === 'all') {
            return $query;
        }

        if ($scope === 'none') {
            return $query->whereRaw('1 = 0');
        }

        if ($hasBranchColumn) {
            if ($user->branch_id === null) {
                return $query->whereRaw('1 = 0');
            }

            $query->where($query->getModel()->qualifyColumn('branch_id'), (int) $user->branch_id);
        }

        if ($scope === 'own' && $ownerColumns !== []) {
            $userId = (int) $user->id;
            $model = $query->getModel();

            $query->where(static function (Builder $sub) use ($model, $ownerColumns, $userId): void {
                foreach ($ownerColumns as $column) {
                    if (str_contains($column, '.')) {
                        [$relation, $relColumn] = explode('.', $column, 2);
                        $sub->orWhereHas($relation, static function (Builder $rq) use ($relColumn, $userId): void {
                            $rq->where($relColumn, $userId);
                        });
                    } else {
                        $sub->orWhere($model->qualifyColumn($column), $userId);
                    }
                }
            });
        }

        return $query;
    }
}
