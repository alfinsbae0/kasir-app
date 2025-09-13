<?php

namespace App\Filament\Pages;

use App\Models\ManageStore;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel\Concerns\HasNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ManageStorePage extends Page implements HasForms
{
    use InteractsWithForms;
    use HasNotifications;

    protected static ?string $navigationIcon = 'heroicon-o-cog';
    protected static ?string $navigationGroup = 'Pengaturan';
    protected static ?string $navigationLabel = 'Pengaturan Toko';
    protected static ?string $title = 'Pengaturan Toko';
    protected static string $view = 'filament.pages.manage-store-page';

    public ?array $data = [];
    public bool $editMode = false;

    public function mount()
    {
        $store = ManageStore::first();

        if ($store) {
            $this->data = $store->toArray();
            if (isset($this->data['store_logo'])) {
                $this->data['store_logo_view'] = $this->data['store_logo'];
            }
        }

        $this->editMode = false;
        $this->form->fill($this->data);
    }

    protected function getFormSchema(): array
    {
        return [

            FileUpload::make('store_logo_view')
                ->label('Logo Toko')
                ->inlineLabel()
                ->directory('logo_toko')
                ->image()
                ->visible(fn() => !$this->editMode)
                ->storeFileNamesIn('original_filename')
                ->disabled()
                ->downloadable()
                ->columnSpanFull(),

            FileUpload::make('store_logo')
                ->label('Logo Toko')
                ->inlineLabel()
                ->directory('logo_toko')
                ->image()
                ->maxSize(5120)
                ->visible(fn() => $this->editMode)
                ->live()
                ->storeFileNamesIn('original_filename')
                ->columnSpanFull(),
            TextInput::make('store_name')
                ->label('Nama Toko')
                ->inlineLabel()
                ->required()
                ->disabled(fn() => !$this->editMode),

            TextInput::make('store_owner')
                ->inlineLabel()
                ->label('Pemilik Toko')
                ->disabled(fn() => !$this->editMode),

            Textarea::make('store_description')
                ->inlineLabel()
                ->label('Deskripsi')
                ->disabled(fn() => !$this->editMode),

            Textarea::make('store_address')
                ->inlineLabel()
                ->label('Alamat Toko')
                ->disabled(fn() => !$this->editMode),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->icon('heroicon-o-pencil-square')
                ->visible(fn() => !$this->editMode)
                ->action(function () {
                    $this->editMode = true;
                    if (isset($this->data['store_logo'])) {
                        $this->data['store_logo'] = $this->data['store_logo_view'];
                    }
                    $this->form->fill($this->data);
                }),

            Action::make('save')
                ->icon('heroicon-o-check')
                ->visible(fn() => $this->editMode)
                ->action('save'),

            Action::make('cancel')
                ->icon('heroicon-o-x-circle')
                ->visible(fn() => $this->editMode)
                ->action('cancel'),
        ];
    }

    public function save()
    {
        $data = $this->form->getState();

        DB::beginTransaction();
        try {
            $store = ManageStore::first() ?? new ManageStore();

            if (!empty($data['store_logo']) && $store->store_logo && $data['store_logo'] !== $store->store_logo) {
                Storage::delete($store->store_logo);
            }

            unset($data['store_logo_view']);
            // if (isset($data['store_logo_view'])) {
            //     unset($data['store_logo_view']);
            // }

            $store->fill($data);
            $store->save();
            DB::commit();

            $this->data = $store->toArray();
            $this->data['store_logo_view'] = $this->data['store_logo'] ?? null;
            // if (isset($this->data['store_logo'])) {
            //     $this->data['store_logo_view'] = $this->data['store_logo'];
            // }

            $this->editMode = false;
            $this->form->fill($this->data);

            Notification::make()
                ->title('Berhasil')
                ->success()
                ->body('Pengaturan toko berhasil diperbarui!')
                ->send();
        } catch (\Exception $e) {
            DB::rollBack();
            Notification::make()
                ->title('Gagal')
                ->danger()
                ->body('Gagal menyimpan pengaturan toko: ' . $e->getMessage())
                ->send();
        }
    }

    public function cancel()
    {
        $store = ManageStore::first();

        if ($store) {
            $this->data = $store->toArray();
            if (isset($this->data['store_logo'])) {
                $this->data['store_logo_view'] = $this->data['store_logo'];
            }
        } else {
            $this->data = [];
        }

        $this->editMode = false;
        $this->form->fill($this->data);
    }

    public function getFormStatePath(): string
    {
        return 'data';
    }
}
