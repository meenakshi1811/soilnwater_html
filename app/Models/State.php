<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A state or union territory of India (the states table), for the State dropdowns.
 */
class State extends Model
{
    public const TYPE_STATE = 'state';

    public const TYPE_UNION_TERRITORY = 'union_territory';

    protected $fillable = ['name', 'code', 'type', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Active ones, states A to Z then union territories A to Z */
    public function scopeForDropdown(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /**
     * For a dropdown: "States" and "Union Territories" groups of names.
     *
     * @return Collection<string, Collection<int, string>>
     */
    public static function grouped(): Collection
    {
        return static::query()->forDropdown()->get(['name', 'type'])
            ->groupBy(fn (State $state) => $state->type === self::TYPE_UNION_TERRITORY ? 'Union Territories' : 'States')
            ->map(fn (Collection $states) => $states->pluck('name')->values());
    }
}
