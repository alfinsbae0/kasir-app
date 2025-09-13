<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Picqer\Barcode\BarcodeGeneratorPNG;

class Products extends Model
{
    use HasFactory;
    protected $fillable = ['product_code', 'name', 'image', 'category_id', 'price', 'stock'];

    public function generateBarcodes(int $quantity = 1): array
    {
        $generator = new BarcodeGeneratorPNG();
        $barcodes = [];

        for ($i = 0; $i < $quantity; $i++) {
            $barcodeImage = $generator->getBarcode($this->product_code, BarcodeGeneratorPNG::TYPE_CODE_128);
            $barcodes[] = [
                'id'          => $this->id,
                'kode_produk' => $this->product_code,
                'nama_produk' => $this->name,
                'harga'       => $this->price,
                'image'       => base64_encode($barcodeImage),
            ];
        }

        return $barcodes;
    }

    public static function generateProductCode(): string
    {
        do {
            $randomNumber = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (self::where('product_code', $randomNumber)->exists());

        return $randomNumber;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
