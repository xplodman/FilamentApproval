<?php

namespace Xplodman\FilamentApproval\Actions;

use Illuminate\Database\Eloquent\Model;
use Xplodman\FilamentApproval\Enums\ApprovalStatusEnum;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;
use Xplodman\FilamentApproval\Models\ApprovalRequest;
use Xplodman\FilamentApproval\Services\ApprovableResolver;
use Xplodman\FilamentApproval\Services\RelationSynchronizer;
use Xplodman\FilamentApproval\Support\AttributeFilter;

/**
 * Applies an approved request to the real model: creates, updates, or
 * deletes it, syncs any declared relations, fires the resource's
 * before/after hooks, and marks the request approved.
 */
class ApproveApprovalRequest
{
    public function handle(ApprovalRequest $record, array $formData): ApprovalRequest
    {
        $requestType = $record->request_type ?? ApprovalTypeEnum::EDIT;
        $modelClass = $record->approvable_type;
        $resolver = new ApprovableResolver($record);
        $resourceClass = $resolver->resourceClass();
        $relations = new RelationSynchronizer($resourceClass);

        $attributes = $requestType === ApprovalTypeEnum::DELETE
            ? []
            : $this->prepareAttributes($record, $modelClass, $formData);

        match ($requestType) {
            ApprovalTypeEnum::CREATE => $this->applyCreate($record, $modelClass, $attributes, $formData, $resourceClass, $relations),
            ApprovalTypeEnum::EDIT => $this->applyEdit($record, $modelClass, $attributes, $formData, $resourceClass, $relations),
            ApprovalTypeEnum::DELETE => $this->applyDelete($record, $modelClass, $resourceClass),
        };

        $record->status = ApprovalStatusEnum::APPROVED;
        $record->decided_by_id = auth()->id();
        $record->decided_at = now();
        $record->save();

        return $record;
    }

    protected function prepareAttributes(ApprovalRequest $record, string $modelClass, array $formData): array
    {
        $proposed = array_merge(is_array($record->attributes) ? $record->attributes : [], $formData);
        $modelInstance = new $modelClass;
        $attributes = AttributeFilter::forModel($modelInstance, $proposed);

        if (method_exists($modelInstance, 'processAttributesBeforeApprovalSave')) {
            return $modelInstance->processAttributesBeforeApprovalSave($attributes, $record);
        }

        return $attributes;
    }

    protected function applyCreate(
        ApprovalRequest $record,
        string $modelClass,
        array $attributes,
        array $formData,
        ?string $resourceClass,
        RelationSynchronizer $relations,
    ): void {
        $this->callHook($resourceClass, 'beforeApprovalCreate', $record);

        /** @var Model $created */
        $created = $modelClass::query()->create($attributes);
        $relations->sync($created, $formData);
        $record->approvable_id = $created->getKey();

        $this->callHook($resourceClass, 'afterApprovalCreate', $record);
    }

    protected function applyEdit(
        ApprovalRequest $record,
        string $modelClass,
        array $attributes,
        array $formData,
        ?string $resourceClass,
        RelationSynchronizer $relations,
    ): void {
        $existing = $modelClass::query()->find($record->approvable_id);

        if (! $existing) {
            return;
        }

        $this->callHook($resourceClass, 'beforeApprovalUpdate', $record);

        $existing->update($attributes);
        $relations->sync($existing, $formData);

        $this->callHook($resourceClass, 'afterApprovalUpdate', $record);
    }

    protected function applyDelete(ApprovalRequest $record, string $modelClass, ?string $resourceClass): void
    {
        $existing = $modelClass::query()->find($record->approvable_id);

        if (! $existing) {
            return;
        }

        $this->callHook($resourceClass, 'beforeApprovalDelete', $record);
        $existing->delete();
        $this->callHook($resourceClass, 'afterApprovalDelete', $record);
    }

    protected function callHook(?string $resourceClass, string $hook, ApprovalRequest $record): void
    {
        if ($resourceClass && method_exists($resourceClass, $hook)) {
            $resourceClass::{$hook}($record);
        }
    }
}
