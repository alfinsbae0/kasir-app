<?php

namespace App\Filament\Resources\ProductsResource\Pages;

use App\Filament\Resources\ProductsResource;
use App\Imports\ImportProducts;
use App\Models\Products;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductsResource::class;

    protected static ?string $title = "Daftar Produk";

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('importProduct')
                ->label('Import Product')
                ->color('danger')
                ->form([
                    FileUpload::make('file')
                        ->label('Pilih File Excel/CSV')
                        ->disk('public')
                        ->directory('imports')
                        ->acceptedFileTypes([
                            'text/csv',
                            'application/csv',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->required(),
                ])
                ->action(function (array $data) {
                    $filePath = $data['file'];

                    try {
                        // Jika file adalah array (multiple upload)
                        if (is_array($filePath)) {
                            $filePath = reset($filePath);
                        }

                        // Dapatkan path lengkap
                        $fullPath = Storage::disk('public')->path($filePath);

                        Excel::import(new ImportProducts, $fullPath);

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Produk berhasil di-import!')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Import')
                            ->body('Terjadi kesalahan: ' . $e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Actions\Action::make('downloadTemplate')
                ->label('Download template')
                ->color('success')
                ->action(function () {
                    return response()->download(storage_path('app/public/product_template.xlsx'));
                }),
            Actions\CreateAction::make()->label('Tambah Produk'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => ListRecords\Tab::make(),
            'banyak' => ListRecords\Tab::make()
                ->query(fn($query) => $query->where('stock', '>', 10))
                ->badge(fn() => Products::where('stock', '>', 10)->count())
                ->badgeColor('success'),
            'sedikit' => ListRecords\Tab::make()
                ->query(fn($query) => $query->whereBetween('stock', [1, 10]))
                ->badge(fn() => Products::whereBetween('stock', [1, 10])->count()),
            'habis' => ListRecords\Tab::make()
                ->query(fn($query) => $query->where('stock', 0))
                ->badge(fn() => Products::where('stock', 0)->count())
                ->badgeColor('danger'),

        ];
    }
}
