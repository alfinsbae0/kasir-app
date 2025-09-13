<!DOCTYPE html>
<html>

<head>
    <title>Barcodes Generated</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

    <style>
        /* Tabel utama */
        table {
            width: auto;
            border-collapse: collapse;
            /* Menghilangkan jarak antarbatas sel */
            margin: 0;
            /* Supaya tabel rata kiri, bukan di tengah */
        }

        td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            font-family: 'serif', sans-serif;
            font-size: 14px;
            /* Ukuran teks lebih besar */
            width: 113px;
            height: auto;
            vertical-align: middle;
            word-wrap: break-word;
        }

        /* Barcode */
        td img {
            width: 100px;
            /* Lebar tetap agar ukuran barcode konsisten */
            height: auto;
            /* Tinggi mengikuti rasio gambar */
            margin: 5px 0;
            /* Jarak (padding) di atas & bawah barcode */
        }

        /* Teks di dalam sel */
        td p {
            margin: 2px;
            white-space: normal;
        }

        /* Khusus untuk nama produk agar uppercase */
        .product-name {
            text-transform: uppercase;
            font-weight: bold;
            /* opsional, jika ingin lebih menonjol */
        }
    </style>
</head>

<body>
    <table>
        @foreach ($barcodes as $index => $barcode)
            @if ($index % 5 == 0)
                <tr>
            @endif

            <td>
                <p class="product-name">{{ $barcode['nama_produk'] }}</p>
                <p>{{ 'Rp ' . number_format($barcode['harga'], 0, ',', '.') }}</p>
                <img src="data:image/png;base64,{{ $barcode['image'] }}" alt="{{ $barcode['kode_produk'] }}">
                <p>{{ $barcode['kode_produk'] }}</p>
            </td>

            @if (($index + 1) % 5 == 0)
                </tr>
            @endif
        @endforeach

        @if (count($barcodes) % 5 != 0)
            </tr>
        @endif
    </table>
</body>

</html>
