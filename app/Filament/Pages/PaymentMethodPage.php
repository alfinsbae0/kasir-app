<?php

namespace App\Filament\Pages;

use App\Models\PaymentMethod;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel\Concerns\HasNotifications;

class PaymentMethodPage extends Page implements HasForms
{

    use InteractsWithForms;
    use HasNotifications;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static string $view = 'filament.pages.payment-method-page';

    protected static ?string $navigationGroup = 'Pengaturan';
    protected static ?string $navigationLabel = 'Metode Pembayaran';
    protected static ?string $title = 'Metode Pembayaran';

    public $paymentSettingId;

    public $is_cash_enabled = true;
    public $is_bank_transfer_enabled = false;
    public $bank_accounts = [];
    public $is_ewallet_enabled = false;
    public $ewallets = [];

    public function mount()
    {
        $setting = PaymentMethod::first() ?? PaymentMethod::create([
            'is_cash_enabled' => true,
        ]);

        $this->paymentSettingId = $setting->id;

        $this->form->fill([
            'is_cash_enabled'          => $setting->is_cash_enabled,
            'is_bank_transfer_enabled' => $setting->is_bank_transfer_enabled,
            'bank_accounts'            => $setting->bank_accounts,
            'is_ewallet_enabled'       => $setting->is_ewallet_enabled,
            'ewallets'                 => $setting->ewallets,
        ]);
    }

    protected function getFormSchema(): array
    {
        return [
            Tabs::make('Payment Settings')
                ->tabs([
                    Tab::make('Cash')
                        ->icon('heroicon-o-currency-dollar')
                        ->schema([
                            Toggle::make('is_cash_enabled')
                                ->label('Aktifkan Cash'),
                        ]),

                    Tab::make('Bank Transfer')
                        ->icon('heroicon-o-building-library')
                        ->schema([
                            Toggle::make('is_bank_transfer_enabled')
                                ->label('Aktifkan Bank Transfer')
                                ->reactive(),
                            Repeater::make('bank_accounts')
                                ->label('Daftar Bank')
                                ->schema([
                                    TextInput::make('bank_name')
                                        ->label('Nama Bank')
                                        ->required(),
                                    TextInput::make('account_number')
                                        ->label('No. Rekening')
                                        ->required(),
                                ])
                                ->createItemButtonLabel('Tambah Bank')
                                ->hidden(fn($get) => $get('is_bank_transfer_enabled') === false),
                        ]),

                    Tab::make('E-Wallet')
                        ->icon('heroicon-o-device-phone-mobile')
                        ->schema([
                            Toggle::make('is_ewallet_enabled')
                                ->label('Aktifkan E-Wallet')
                                ->reactive(),
                            Repeater::make('ewallets')
                                ->label('Daftar E-Wallet')
                                ->schema([
                                    Select::make('provider')
                                        ->label('Provider')
                                        ->options([
                                            'dana'      => 'DANA',
                                            'ovo'       => 'OVO',
                                            'shopeepay' => 'ShopeePay',
                                            'gopay'     => 'GoPay',
                                            'linkaja'   => 'LinkAja',
                                        ])
                                        ->searchable()
                                        ->required(),
                                    TextInput::make('phone_number')
                                        ->label('No. HP / E-Wallet ID')
                                        ->required(),
                                ])
                                ->createItemButtonLabel('Tambah E-Wallet')
                                ->hidden(fn($get) => $get('is_ewallet_enabled') === false),
                        ]),
                ]),
        ];
    }

    public function submit()
    {
        $data = $this->form->getState();

        $setting = PaymentMethod::findOrFail($this->paymentSettingId);

        $setting->update($data);

        Notification::make()
            ->title('Berhasil!')
            ->body('Pengaturan pembayaran berhasil disimpan.')
            ->success()
            ->send();
    }
}
