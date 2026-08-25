<?php

namespace Xplodman\FilamentApproval\Actions;

use Illuminate\Database\Eloquent\Model;
use Xplodman\FilamentApproval\Enums\ApprovalStatusEnum;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;
use Xplodman\FilamentApproval\Models\ApprovalRequest;

/**
 * Creates the pending ApprovalRequest record for a create, edit, or delete
 * request. This is the only place that writes a new approval request, used
 * by both intercept traits.
 */
class SubmitApprovalRequest
{
    public function handle(
        ApprovalTypeEnum $type,
        string $approvableType,
        ?string $approvableId,
        array $attributes,
        array $originalData,
        ?string $resourceClass,
    ): Model {
        $approvalModel = config('filamentapproval.approval_request_model', ApprovalRequest::class);

        return $approvalModel::create([
            'request_type' => $type,
            'requester_id' => auth()->id(),
            'approvable_type' => $approvableType,
            'approvable_id' => $approvableId,
            'attributes' => $attributes,
            'relationships' => [],
            'original_data' => $originalData,
            'resource_class' => $resourceClass,
            'status' => ApprovalStatusEnum::PENDING,
        ]);
    }
}
