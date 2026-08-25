<?php

namespace Xplodman\FilamentApproval\Services;

use Illuminate\Database\Eloquent\Model;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;
use Xplodman\FilamentApproval\Models\ApprovalRequest;

/**
 * Resolves the two things every approval page/action needs from an
 * ApprovalRequest record: the Filament resource class that owns the
 * approvable model, and a model instance representing it (either the real
 * persisted record, or an in-memory one filled with the proposed/original
 * data when no persisted record exists yet).
 */
class ApprovableResolver
{
    public function __construct(protected ApprovalRequest $record) {}

    public function resourceClass(): ?string
    {
        if ($this->record->resource_class) {
            return $this->record->resource_class;
        }

        $approvableType = $this->record->approvable_type;

        return method_exists($approvableType, 'getResource')
            ? $approvableType::getResource()
            : null;
    }

    public function existingModel(): ?Model
    {
        if (! $this->record->approvable_id) {
            return null;
        }

        return $this->record->approvable_type::find($this->record->approvable_id);
    }

    /**
     * A model instance suitable for rendering the resource form: the real
     * record when one exists, otherwise a transient instance filled with
     * the relevant payload for the request type.
     */
    public function modelInstance(): Model
    {
        if ($this->record->request_type === ApprovalTypeEnum::DELETE) {
            return $this->existingModel() ?? $this->fill($this->originalData());
        }

        if ($this->record->request_type === ApprovalTypeEnum::EDIT) {
            return $this->existingModel() ?? $this->fill($this->proposedAttributes());
        }

        return $this->fill($this->proposedAttributes());
    }

    protected function fill(array $data): Model
    {
        $modelClass = $this->record->approvable_type;
        $model = new $modelClass;
        $model->fill($data);

        return $model;
    }

    protected function originalData(): array
    {
        return is_array($this->record->original_data) ? $this->record->original_data : [];
    }

    protected function proposedAttributes(): array
    {
        return is_array($this->record->attributes) ? $this->record->attributes : [];
    }
}
