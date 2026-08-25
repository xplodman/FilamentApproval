<?php

namespace Xplodman\FilamentApproval\Concerns;

use Filament\Actions;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Xplodman\FilamentApproval\Actions\SubmitApprovalRequest;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;
use Xplodman\FilamentApproval\Support\ApprovalGate;

/**
 * Trait to intercept Filament's CreateRecord flow and submit an
 * ApprovalRequest instead of saving directly, for users who can't bypass
 * approval.
 */
trait InterceptsCreateForApproval
{
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (ApprovalGate::canBypass()) {
            return $data;
        }

        $data = array_merge($this->data, $data);

        app(SubmitApprovalRequest::class)->handle(
            type: ApprovalTypeEnum::CREATE,
            approvableType: $this->getModel(),
            approvableId: null,
            attributes: $data,
            originalData: [],
            resourceClass: $this->getResource(),
        );

        // Stop Filament from creating the real record.
        return [];
    }

    protected function handleRecordCreation(array $data): Model
    {
        if (ApprovalGate::canBypass()) {
            return method_exists(get_parent_class($this) ?: self::class, 'handleRecordCreation')
                ? parent::handleRecordCreation($data)
                : new ($this->getModel())();
        }

        Notification::make()
            ->title('Approval Requested')
            ->body('Your ' . class_basename($this->getModel()) . ' creation request has been submitted for approval.')
            ->success()
            ->send();

        return new ($this->getModel())();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return ApprovalGate::canBypass() ? parent::getCreatedNotification() : null;
    }

    protected function getCreateFormAction(): Actions\Action
    {
        return parent::getCreateFormAction()
            ->label(fn () => ApprovalGate::canBypass() ? 'Create' : 'Submit for Approval');
    }
}
