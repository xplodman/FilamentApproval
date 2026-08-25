<?php

namespace Xplodman\FilamentApproval\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Xplodman\FilamentApproval\Enums\ApprovalStatusEnum;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;

/**
 * @property string $id
 * @property ApprovalTypeEnum $request_type
 * @property int $requester_id
 * @property string $approvable_type
 * @property string|null $approvable_id
 * @property array|null $attributes
 * @property array|null $relationships
 * @property array|null $original_data
 * @property string|null $resource_class
 * @property ApprovalStatusEnum $status
 * @property int|null $decided_by_id
 * @property string|null $decided_reason
 * @property Carbon|null $decided_at
 */
class ApprovalRequest extends Model
{
    use HasUlids;

    protected $casts = [
        'request_type' => ApprovalTypeEnum::class,
        'attributes' => 'array',
        'relationships' => 'array',
        'original_data' => 'array',
        'decided_at' => 'datetime',
        'status' => ApprovalStatusEnum::class,
    ];

    protected $attributes = [
        'request_type' => 'edit',
        'status' => 'pending',
    ];

    protected $fillable = [
        'request_type',
        'requester_id',
        'approvable_type',
        'approvable_id',
        'attributes',
        'relationships',
        'original_data',
        'resource_class',
        'status',
        'decided_by_id',
        'decided_reason',
        'decided_at',
    ];

    public function approvable()
    {
        return $this->morphTo();
    }

    public function requester()
    {
        return $this->belongsTo(config('filamentapproval.user_model', config('auth.providers.users.model', 'App\Models\User')), 'requester_id');
    }

    public function decidedBy()
    {
        return $this->belongsTo(config('filamentapproval.user_model', config('auth.providers.users.model', 'App\Models\User')), 'decided_by_id');
    }

    public function isCreateRequest(): bool
    {
        return $this->request_type === ApprovalTypeEnum::CREATE;
    }

    public function isEditRequest(): bool
    {
        return $this->request_type === ApprovalTypeEnum::EDIT;
    }

    public function isDeleteRequest(): bool
    {
        return $this->request_type === ApprovalTypeEnum::DELETE;
    }

    public function isPending(): bool
    {
        return $this->status === ApprovalStatusEnum::PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === ApprovalStatusEnum::APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === ApprovalStatusEnum::REJECTED;
    }
}
