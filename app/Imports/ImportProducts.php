<?php

namespace App\Imports;

use App\Models\Category;
use App\Models\Products;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Str;

class ImportProducts implements ToModel, WithHeadingRow
{
    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        $categoryName = trim($row['kategori'] ?? '');
        $category = null;
        if ($categoryName) {
            $category = Category::firstOrCreate(['name' => $categoryName]);
        }

        $imagePath = null;
        if (!empty($row['gambar_produk'])) {
            $imagePath = $this->handleImage($row['gambar_produk']);
        }

        return new Products([
            'product_code' => Products::generateProductCode(),
            'name' => $row['nama_produk'] ?? 'No Name',
            'category_id' => $category ? $category->id : null,
            'price' => (int)($row['harga'] ?? 0),
            'stock' => (int)($row['stok']),
            'image' => $imagePath
        ]);
    }

    protected function handleImage($value)
    {
        if (Str::startsWith($value, ['http://', 'https://'])) {
            try {
                $contents = file_get_contents($value);
            } catch (\Exception $e) {
                return null;
            }

            $pathInfo = pathinfo(parse_url($value, PHP_URL_PATH));
            $extension = strtolower($pathInfo['extension'] ?? '');

            $allowedExtensions = ['png', 'jpg', 'jpeg'];
            if (! in_array($extension, $allowedExtensions)) {
                return null;
            }

            $filename = uniqid() . '.' . $extension;
            $newPath  = 'product_image/' . $filename;

            Storage::disk('public')->put($newPath, $contents);
            return $newPath;
        } else {
            if (! file_exists($value)) {
                return null;
            }

            $extension = strtolower(pathinfo($value, PATHINFO_EXTENSION));
            $allowedExtensions = ['png', 'jpg', 'jpeg'];
            if (! in_array($extension, $allowedExtensions)) {
                return null;
            }

            $contents = file_get_contents($value);
            $filename = uniqid() . '.' . $extension;
            $newPath  = 'product_image/' . $filename;

            Storage::disk('public')->put($newPath, $contents);
            return $newPath;
        }
    }
}
