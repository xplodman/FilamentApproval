<?php

namespace Xplodman\FilamentApproval\Services;

use Illuminate\Database\Eloquent\Model;
use Xplodman\FilamentApproval\Enums\RelationTypeEnum;

/**
 * Applies relation data (belongsTo/belongsToMany/morphToMany/hasMany/morphMany)
 * captured on an approved request to the target model, driven by a map the
 * owning Filament resource declares via `approvalRelations()`, or the
 * `filamentapproval.approvable_relations` config as a fallback.
 */
class RelationSynchronizer
{
    public function __construct(protected ?string $resourceClass) {}

    public function sync(Model $model, array $data): void
    {
        $map = $this->relationsMap($model);

        if ($map === []) {
            return;
        }

        foreach ($map as $relation => $definition) {
            if (! method_exists($model, $relation)) {
                continue;
            }

            $this->applyRelation($model, $relation, $definition, $data);
        }
    }

    protected function applyRelation(Model $model, string $relation, array $definition, array $data): void
    {
        $type = $definition['type'] ?? null;
        $field = $definition['field'] ?? ($type === RelationTypeEnum::BELONGS_TO->value
            ? "{$relation}_id"
            : "{$relation}_ids");

        if (! array_key_exists($field, $data)) {
            return;
        }

        $value = $data[$field];
        $related = $model->{$relation}();

        match ($type) {
            RelationTypeEnum::BELONGS_TO->value => $this->syncBelongsTo($model, $related, $value),
            RelationTypeEnum::BELONGS_TO_MANY->value, RelationTypeEnum::MORPH_TO_MANY->value => $this->syncMany($related, $value, $definition['sync'] ?? true),
            RelationTypeEnum::HAS_MANY->value, RelationTypeEnum::MORPH_MANY->value => $this->syncHasMany($related, $value, $definition['mode'] ?? 'replace'),
            default => null,
        };
    }

    protected function syncBelongsTo(Model $model, $related, mixed $value): void
    {
        $value ? $related->associate($value) : $related->dissociate();
        $model->save();
    }

    protected function syncMany($related, mixed $value, bool $sync): void
    {
        $ids = is_array($value) ? $value : [];
        $sync ? $related->sync($ids) : $related->attach($ids);
    }

    protected function syncHasMany($related, mixed $value, string $mode): void
    {
        $items = is_array($value) ? $value : [];

        if ($mode === 'replace') {
            $related->delete();

            if ($items !== []) {
                $related->createMany($items);
            }

            return;
        }

        foreach ($items as $attributes) {
            if (! is_array($attributes)) {
                continue;
            }

            if (isset($attributes['id'])) {
                $related->getRelated()->newQuery()->whereKey($attributes['id'])->update($attributes);
            } else {
                $related->create($attributes);
            }
        }
    }

    protected function relationsMap(Model $model): array
    {
        if ($this->resourceClass && method_exists($this->resourceClass, 'approvalRelations')) {
            $map = $this->resourceClass::approvalRelations();

            if (is_array($map)) {
                return $map;
            }
        }

        $config = config('filamentapproval.approvable_relations', []);
        $map = $config[$model::class] ?? [];

        return is_array($map) ? $map : [];
    }
}
