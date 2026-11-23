<?php

namespace App\Filament\Shop\Pages;

use App\Models\RepairStatus;
use App\Models\Shop;
use App\Models\ShopSettings as ShopSettingsModel;
use App\Shops\WorkflowManager;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class Workflow extends Page
{
    protected static ?string $navigationLabel = 'Workflow labels';

    protected static ?string $title = 'Workflow labels';

    protected static ?string $slug = 'workflow';

    protected string $view = 'filament.shop.pages.workflow';

    /**
     * @var array<string, mixed>
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill($this->formState());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('collection_sms_enabled')
                    ->label('Send a collection-ready SMS by default')
                    ->helperText('Warning: turning this off immediately suppresses any queued, unsent Ready for Collection SMS messages.'),
                Repeater::make('statuses')
                    ->label('Status labels')
                    ->helperText('Staff labels appear in the counter app. Public labels appear on customer tracking pages and SMS notifications.')
                    ->itemLabel(fn (array $state): ?string => isset($state['key']) ? ucfirst(str_replace('_', ' ', (string) $state['key'])) : null)
                    ->schema([
                        TextInput::make('key')
                            ->label('Stable key')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('staff_label')
                            ->label('Staff label')
                            ->required()
                            ->maxLength(80),
                        TextInput::make('public_label')
                            ->label('Public label')
                            ->required()
                            ->maxLength(80),
                    ])
                    ->columns(['default' => 1, 'lg' => 3])
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false),
            ])
            ->statePath('data');
    }

    /**
     * @return array<int, array{key: string, staff_label: string, public_label: string}>
     */
    public function previewStatuses(): array
    {
        return $this->statusesForCurrentShop();
    }

    public function save(): void
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        $data = $this->form->getState();

        try {
            app(WorkflowManager::class)->update(
                shop: $tenant,
                collectionSmsEnabled: (bool) ($data['collection_sms_enabled'] ?? false),
                statuses: $data['statuses'] ?? [],
                actor: auth()->user(),
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            Notification::make()
                ->danger()
                ->title('Workflow labels could not be saved.')
                ->send();

            return;
        }

        $this->form->fill($this->formState());

        Notification::make()
            ->success()
            ->title('Workflow labels updated')
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    private function formState(): array
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        return app(TenantContext::class)->run($tenant->id, function () use ($tenant): array {
            $settings = ShopSettingsModel::query()->where('shop_id', $tenant->id)->first();

            return [
                'collection_sms_enabled' => $settings?->collection_sms_enabled ?? true,
                'statuses' => $this->statusesForCurrentShop(),
            ];
        });
    }

    /**
     * @return array<int, array{key: string, staff_label: string, public_label: string}>
     */
    private function statusesForCurrentShop(): array
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        return app(TenantContext::class)->run($tenant->id, fn () => RepairStatus::query()
            ->where('shop_id', $tenant->id)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (RepairStatus $status): array => [
                'key' => $status->key,
                'staff_label' => $status->staff_label,
                'public_label' => $status->public_label,
            ])
            ->all());
    }
}
