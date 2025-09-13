<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice</title>

    <!-- Reset margin & padding saat print, dan set lebar kertas -->
    <style>
        /* Atur ukuran halaman saat di-print: lebar 80mm, tinggi auto */
        @page {
            size: 80mm auto;
            margin: 0;
            /* Hilangkan margin default browser */
        }

        @media print {
            body {
                margin: 0;
                padding: 0;
            }

            /* Supaya konten tidak terpotong, kita buat lebar container = 80mm */
            .receipt {
                width: 70mm;
                margin: 0 auto;
                /* Agar posisinya center di kertas */
            }
        }

        /* Styling umum untuk tampilan di layar maupun cetak */
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            /* Font kecil agar muat di kertas thermal */
        }

        .receipt {
            width: 70mm;
            margin: 10px auto;
            padding: 10px;
            /* border: 1px solid #ccc; */
        }

        /* Judul / nama toko */
        .store-name {
            text-align: center;
            font-weight: bold;
            margin-bottom: 5px;
        }

        /* Info detail invoice */
        /* .invoice-info {
            text-align: left;
        } */

        /* Tabel item belanja */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        td,
        th {
            padding: 4px 0;
        }

        /* Garis pemisah */
        .separator {
            border-top: 1px dashed #000;
            margin: 8px 0;
        }

        /* Total */
        .total {
            font-weight: bold;
        }

        /* Footer */
        .footer {
            text-align: center;
            /* margin-top: 10px; */
        }
    </style>
</head>

<body>

    <div class="receipt">
        <!-- Nama Toko -->
        <div class="store-name">
            {{ $store->store_name ?? 'Nama Toko' }}
            <p style="font-weight: normal;">{{ $store->store_address }}</p>
        </div>

        <div class="separator"></div>

        <!-- Info Invoice -->
        <div class="invoice-info">
            <table>
                <tr>
                    <td style="text-align: left">
                        {{ $transaction->created_at->format('d-m-Y') ?? now()->format('d-m-Y') }}</td>
                    <td style="text-align: right">
                        {{ $transaction->created_at->format('H:i') ?? now()->format('H:i') }}</td>
                    {{-- {{ $transaction->created_at->format('d-m-Y H:i') ?? now()->format('d-m-Y H:i') }}</td> --}}

                </tr>
                <tr>
                    <td style="text-align: left">Order ID : </td>
                    <td style="text-align: right">{{ $transaction->transaction_code ?? '#XXXXXX' }}</td>
                </tr>
            </table>
        </div>

        <div class="separator"></div>

        <!-- Tabel Item -->
        <table>
            <thead>
                <tr>
                    <th style="text-align:left;">Item</th>
                    <th style="text-align:right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>
                            {{ $item['name'] ?? 'Produk' }} <br>
                            x {{ $item['qty'] ?? 1 }} @ {{ number_format($item['price'] ?? 0, 0, ',', '.') }}
                        </td>
                        <td style="text-align:right;">
                            {{ number_format(($item['qty'] ?? 1) * ($item['price'] ?? 0), 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="separator"></div>

        <!-- Total -->
        <table>
            <tr>
                <td style="text-align:left;" class="total">Total</td>
                <td style="text-align:right;" class="total">
                    {{ number_format($transaction->total_price ?? 0, 0, ',', '.') }}
                </td>
            </tr>
            {{-- <tr>
                <td style="text-align:left;" class="total">{{ $transaction->payment }}</td>
                <td style="text-align:left;" class="total">
                    {{ number_format($transaction->total_price ?? 0, 0, ',', '.') }}</td>
            </tr> --}}
        </table>

        <div class="separator"></div>

        <!-- Footer: Terima Kasih & Info Toko -->
        <div class="footer">
            <p>Terima kasih atas kunjungan anda</p>
            <p>{{ $store->store_name ?? 'Alamat Toko' }} <br> {{ $store->store_address ?? 'Alamat Toko' }}</p>
        </div>
    </div>
</body>

</html>
