<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** The search box of a list page. */
class ListSearch
{
    /**
     * Every word must be found in at least one of the columns, so "Santos, Maria" finds Maria Santos.
     *
     * @param  list<string>  $columns  own columns, or "relation.column"
     */
    public static function apply(Builder $query, string $search, array $columns): Builder
    {
        foreach (preg_split('/[\s,]+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $like = '%'.$word.'%';
            $query->where(function (Builder $query) use ($columns, $like): void {
                foreach ($columns as $column) {
                    if (str_contains($column, '.')) {
                        $query->orWhereHas(Str::beforeLast($column, '.'), fn (Builder $related) => $related->where(Str::afterLast($column, '.'), 'like', $like));
                    } else {
                        $query->orWhere($column, 'like', $like);
                    }
                }
            });
        }

        return $query;
    }
}
