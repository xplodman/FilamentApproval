<?php

namespace Xplodman\FilamentApproval\Actions;

use Xplodman\FilamentApproval\Enums\ApprovalStatusEnum;
use Xplodman\FilamentApproval\Models\ApprovalRequest;

class RejectApprovalRequest
{
    public function handle(ApprovalRequest $record, ?string $reason): ApprovalRequest
    {
        if (! $record->isPending()) {
            throw new \RuntimeException('Only pending requests can be rejected.');
        }

        $record->update([
            'status' => ApprovalStatusEnum::REJECTED,
            'decided_by_id' => auth()->id(),
            'decided_reason' => $reason,
            'decided_at' => now(),
        ]);

        return $record;
    }
}
