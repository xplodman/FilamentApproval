<?php

namespace Xplodman\FilamentApproval\Resources\ApprovalRequestResource\Pages;

use Filament\Actions;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Xplodman\FilamentApproval\Actions\ApproveApprovalRequest;
use Xplodman\FilamentApproval\Actions\RejectApprovalRequest;
use Xplodman\FilamentApproval\Models\ApprovalRequest;
use Xplodman\FilamentApproval\Resources\ApprovalRequestResource;
use Xplodman\FilamentApproval\Services\ApprovableResolver;
use Xplodman\FilamentApproval\Support\ApprovalGate;

class EditApprovalRequest extends EditRecord
{
    protected static string $resource = ApprovalRequestResource::class;

    public function getTitle(): string
    {
        $record = $this->approvalRecord();
        $approvableType = class_basename($record->approvable_type);

        return "{$record->request_type->getLabel()} ({$approvableType}) Request";
    }

    protected function getHeaderActions(): array
    {
        $actions = parent::getHeaderActions();

        $actions[] = Actions\Action::make('viewDiff')
            ->label('View Diff')
            ->icon('heroicon-o-arrow-path-rounded-square')
            ->modalHeading('Changes Diff')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalContent(function () {
                $record = $this->approvalRecord();

                $view = view('filamentapproval::approval-requests.diff', [
                    'record' => $record,
                    'original' => is_array($record->original_data) ? $record->original_data : [],
                    'proposed' => is_array($record->attributes) ? $record->attributes : [],
                ]);

                return new HtmlString($view->render());
            });

        return $actions;
    }

    public function form(Schema $schema): Schema
    {
        $record = $this->approvalRecord();
        $resolver = new ApprovableResolver($record);
        $resourceClass = $resolver->resourceClass();

        if (! $resourceClass) {
            throw new \RuntimeException("No valid resource class found for approvable type: {$record->approvable_type}");
        }

        $schema->record($resolver->modelInstance());

        return $resourceClass::form($schema)->disabled(! $record->isPending());
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->approvalRecord();
        $source = $record->isDeleteRequest() ? $record->original_data : $record->attributes;

        return is_array($source) ? array_merge($data, $source) : $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(ApproveApprovalRequest::class)->handle($this->approvalRecord(), $data);
    }

    protected function getSaveFormAction(): Actions\Action
    {
        return parent::getSaveFormAction()
            ->label('Approve')
            ->visible(fn () => $this->approvalRecord()->isPending())
            ->authorize(fn () => ApprovalGate::canApprove());
    }

    protected function getCancelFormAction(): Actions\Action
    {
        return Actions\Action::make('reject')
            ->label('Reject')
            ->color('danger')
            ->visible(fn () => $this->approvalRecord()->isPending())
            ->modalHeading('Reject Approval Request')
            ->modalSubmitActionLabel('Reject')
            ->requiresConfirmation()
            ->schema([
                Textarea::make('decided_reason')
                    ->label('Reason')
                    ->rows(5)
                    ->required()
                    ->maxLength(1000),
            ])
            ->authorize(fn () => ApprovalGate::canReject())
            ->action(function (array $data) {
                if (! ApprovalGate::canReject()) {
                    abort(403, 'You are not authorized to reject this approval request.');
                }

                app(RejectApprovalRequest::class)->handle($this->approvalRecord(), $data['decided_reason'] ?? null);

                $this->redirect(static::getResource()::getUrl('index'));
            });
    }

    protected function approvalRecord(): ApprovalRequest
    {
        /** @var ApprovalRequest $record */
        $record = $this->getRecord();

        return $record;
    }
}
