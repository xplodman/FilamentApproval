<?php

namespace Xplodman\FilamentApproval\Concerns;

use Filament\Actions;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Xplodman\FilamentApproval\Actions\SubmitApprovalRequest;
use Xplodman\FilamentApproval\Enums\ApprovalStatusEnum;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;
use Xplodman\FilamentApproval\Models\ApprovalRequest;
use Xplodman\FilamentApproval\Support\ApprovalGate;
use Xplodman\FilamentApproval\Support\ChangeDiffer;

/**
 * Trait to intercept Filament's EditRecord flow and submit an
 * ApprovalRequest instead of updating/deleting directly, for users who
 * can't bypass approval.
 */
trait InterceptsEditForApproval
{
    protected function getHeaderActions(): array
    {
        $actions = method_exists(get_parent_class($this) ?: self::class, 'getHeaderActions')
            ? parent::getHeaderActions()
            : [];

        $actions[] = DeleteAction::make()
            ->before(function (DeleteAction $action) {
                if (ApprovalGate::canBypass()) {
                    return;
                }

                /** @var Model $record */
                $record = $this->getRecord();

                if ($this->hasPendingApproval($record)) {
                    $this->notifyPendingApprovalExists();
                    $action->cancel();

                    return;
                }

                app(SubmitApprovalRequest::class)->handle(
                    type: ApprovalTypeEnum::DELETE,
                    approvableType: $this->getModel(),
                    approvableId: $record->getKey(),
                    attributes: [],
                    originalData: $record->getAttributes(),
                    resourceClass: $this->getResource(),
                );

                Notification::make()
                    ->title('Approval Requested')
                    ->body('Your request has been submitted for approval.')
                    ->success()
                    ->send();

                $action->cancel();
            });

        return $actions;
    }

    protected function beforeSave(): void
    {
        if (ApprovalGate::canBypass()) {
            return;
        }

        /** @var Model $record */
        $record = $this->getRecord();

        if ($this->hasPendingApproval($record)) {
            $this->notifyPendingApprovalExists();
            $this->halt();
        }

        $formData = (property_exists($this, 'data') && is_array($this->data ?? null)) ? $this->data : [];

        if (! $this->submitEditApprovalIfChanged($record, $formData)) {
            return;
        }

        Notification::make()
            ->title('Approval Requested')
            ->body('Your changes will be applied after approval.')
            ->success()
            ->send();

        $this->halt();
    }

    /**
     * Safeguard: if `beforeSave()` didn't halt execution for some reason,
     * still route the update through approval rather than saving directly.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (ApprovalGate::canBypass()) {
            return parent::handleRecordUpdate($record, $data);
        }

        if ($this->submitEditApprovalIfChanged($record, $data)) {
            return $record;
        }

        return parent::handleRecordUpdate($record, $data);
    }

    protected function getSaveFormAction(): Actions\Action
    {
        return parent::getSaveFormAction()
            ->label(fn () => ApprovalGate::canBypass() ? 'Save' : 'Submit for Approval');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
    }

    /**
     * Submits an edit approval request if `$incoming` actually differs from
     * the record's current attributes. Returns whether a request was
     * submitted.
     */
    protected function submitEditApprovalIfChanged(Model $record, array $incoming): bool
    {
        $original = $record->getAttributes();
        $differ = ChangeDiffer::forModel($record);

        if (! $differ->hasChanges($original, $incoming)) {
            return false;
        }

        app(SubmitApprovalRequest::class)->handle(
            type: ApprovalTypeEnum::EDIT,
            approvableType: $this->getModel(),
            approvableId: $record->getKey(),
            attributes: $incoming,
            originalData: $original,
            resourceClass: $this->getResource(),
        );

        return true;
    }

    protected function hasPendingApproval(Model $record): bool
    {
        $approvalModel = config('filamentapproval.approval_request_model', ApprovalRequest::class);

        return $approvalModel::query()
            ->where('approvable_type', $this->getModel())
            ->where('approvable_id', $record->getKey())
            ->where('status', ApprovalStatusEnum::PENDING->value)
            ->exists();
    }

    protected function notifyPendingApprovalExists(): void
    {
        Notification::make()
            ->warning()
            ->title('Pending Approval Exists')
            ->body(class_basename($this->getModel()) . ' already has changes awaiting approval.')
            ->persistent()
            ->send();
    }
}
