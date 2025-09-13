<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductsResource\Pages;
use App\Models\Products;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductsResource extends Resource
{
    protected static ?string $model = Products::class;

    protected static ?string $navigationIcon = 'heroicon-s-square-3-stack-3d';

    protected static ?string $navigationLabel = 'Produk';

    protected static ?string $navigationGroup = 'Manajemen Produk';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\FileUpload::make('image')
                    ->label('Gambar Produk')
                    ->image()
                    ->storeFileNamesIn('original_filename')
                    ->directory('product_image'),
                Forms\Components\TextInput::make('product_code')
                    ->label('Kode Produk')
                    ->default(fn() => Products::generateProductCode())
                    ->disabled()
                    ->dehydrated(true),
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('category_id')
                    ->relationship('category', 'name')
                    ->required(),
                Forms\Components\TextInput::make('price')
                    ->numeric()
                    ->required()
                    ->prefix('Rp'),
                Forms\Components\TextInput::make('stock')
                    ->numeric()
                    ->required()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('Gambar Produk'),
                Tables\Columns\TextColumn::make('product_code')->sortable()->searchable()->label('Kode Produk'),
                Tables\Columns\TextColumn::make('name')->sortable()->searchable()->label('Nama Produk'),
                Tables\Columns\TextColumn::make('category.name')->label('Category')->sortable()->label('Kategori'),
                Tables\Columns\TextColumn::make('price')->money('IDR')->sortable()->label('Harga'),
                Tables\Columns\TextColumn::make('stock')->label('Stok')->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make("generate barcode")
                    ->form([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Jumlah per Produk')
                            ->numeric()
                            ->default(1)
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $barcodes = [];
                        $quantity = $data['quantity'] ?? 1;

                        foreach ($records as $record) {
                            $barcodes = array_merge($barcodes, $record->generateBarcodes($quantity));
                        }

                        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.barcodes', ['barcodes' => $barcodes])
                            ->setPaper('a4', 'portrait')
                            ->setOptions([
                                'isHtml5ParserEnabled' => true,
                                'isRemoteEnabled' => true,
                            ]);

                        return response()->streamDownload(fn() => print($pdf->output()), "barcodes.pdf");
                    })
                    ->label('Generate Barcodes')
                    ->color('success'),
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),

                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProducts::route('/create'),
            'edit' => Pages\EditProducts::route('/{record}/edit'),
        ];
    }
}
