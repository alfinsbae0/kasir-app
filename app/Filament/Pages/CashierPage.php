<?php

namespace App\Filament\Pages;

use App\Models\ManageStore;
use App\Models\PaymentMethod;
use App\Models\Products;
use App\Models\Transaction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class CashierPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationLabel = 'Kasir';
    protected static ?string $title = '';

    protected static string $view = 'filament.pages.cashier-page';

    public $cart = [];
    public $paymentMethod;
    public $availablePaymentMethods = [];
    public $bankAccounts = [];
    public $eWallets = [];
    public $transactionData = [];

    public $selectedBank;
    public $selectedEWallet;
    public $selectedCategory = null;

    public bool $showConfirmationModal = false;
    public bool $showSuccessModal = false;

    public function mount()
    {
        $settings = PaymentMethod::first();

        if ($settings) {
            if ($settings->is_cash_enabled) {
                $this->availablePaymentMethods['cash'] = 'Cash';
            }

            if ($settings->is_bank_transfer_enabled) {
                $this->availablePaymentMethods['transfer_bank'] = 'Bank Transfer';
                $this->bankAccounts = $settings->bank_accounts ?? [];
            }

            if ($settings->is_ewallet_enabled) {
                $this->availablePaymentMethods['e_wallet'] = 'E-Wallet';
                $this->eWallets = $settings->ewallets ?? [];
            }
        }

        if (! empty($this->availablePaymentMethods)) {
            $this->paymentMethod = array_key_first($this->availablePaymentMethods);
        }
    }

    public function addToCart($productId)
    {
        $product = Products::find($productId);
        if (!$product) return;

        $existingItemIndex = $this->findCartItemIndex($productId);

        if ($existingItemIndex !== false) {
            $this->cart[$existingItemIndex]['quantity'] += 1;
            $this->cart[$existingItemIndex]['subtotal'] = $this->cart[$existingItemIndex]['quantity'] * $this->cart[$existingItemIndex]['price'];
        } else {
            $this->cart[] = [
                'id' => $product->id,
                'image' => $product->image,
                'name' => $product->name,
                'price' => $product->price,
                'quantity' => 1,
                'subtotal' => $product->price
            ];
        }
    }

    public function decreaseQuantity($index)
    {
        if (!isset($this->cart[$index])) return;

        if ($this->cart[$index]['quantity'] > 1) {
            // Kurangi qty jika lebih dari 1
            $this->cart[$index]['quantity'] -= 1;
            // Update subtotal
            $this->cart[$index]['subtotal'] = $this->cart[$index]['quantity'] * $this->cart[$index]['price'];
        } else {
            // Hapus item jika qty = 1
            $this->removeFromCart($index);
        }
    }

    public function increaseQuantity($index)
    {
        if (!isset($this->cart[$index])) return;

        // Tambah qty
        $this->cart[$index]['quantity'] += 1;
        // Update subtotal
        $this->cart[$index]['subtotal'] = $this->cart[$index]['quantity'] * $this->cart[$index]['price'];
    }

    public function removeFromCart($index)
    {
        unset($this->cart[$index]);
        $this->cart = array_values($this->cart);
    }

    public function updateQuantity($index, $quantity)
    {
        if (!isset($this->cart[$index])) return;

        $quantity = max(1, (int)$quantity); // Pastikan qty minimal 1
        $this->cart[$index]['quantity'] = $quantity;
        $this->cart[$index]['subtotal'] = $quantity * $this->cart[$index]['price'];
    }

    public function clearCart()
    {
        $this->cart = [];
    }

    public function checkout()
    {

        if (empty($this->cart)) {
            Notification::make()
                ->color('danger')
                ->danger()
                ->title('Keranjang Masih Kosong!')
                ->body('Silakan pilih produk untuk melanjutkan')
                ->persistent()
                ->icon('heroicon-o-exclamation-circle')
                ->send();
            return;
        }

        if ($this->paymentMethod === 'cash') {
            // ...
        } elseif ($this->paymentMethod === 'transfer_bank') {
            if (!$this->selectedBank) {
                Notification::make()
                    ->color('danger')
                    ->danger()
                    ->title('Bank Belum Dipilih')
                    ->body('Silakan pilih bank tujuan transfer untuk melanjutkan pembayaran')
                    ->icon('heroicon-o-exclamation-circle')
                    ->send();

                return;
            }
        } else {
            if (!$this->selectedEWallet) {
                Notification::make()
                    ->color('danger')
                    ->danger()
                    ->title('E-Wallet Belum Dipilih')
                    ->body('Silakan pilih E-Wallet untuk melanjutkan pembayaran')
                    ->persistent()
                    ->icon('heroicon-o-exclamation-circle')
                    ->send();

                return;
            }
        }

        $this->showConfirmationModal = true;
    }

    public function filterByCategory($category)
    {
        $this->selectedCategory = $category;
    }

    public function getCartTotal()
    {
        return array_sum(array_column($this->cart, 'subtotal'));
    }

    public function getCartCount()
    {
        return array_sum(array_column($this->cart, 'quantity'));
    }

    public function placeOrder()
    {
        $transaction_code = Transaction::generateTransactionCode();

        $payment = '';

        if ($this->paymentMethod === 'transfer_bank') {
            $payment = $this->selectedBank;
        } else if ($this->paymentMethod === 'e_wallet') {
            $payment = $this->selectedEWallet;
        } else {
            $payment = $this->paymentMethod;
        }

        $this->transactionData = [
            'date' => now()->format('d-m-Y'),
            'transaction_code' => $transaction_code,
            'items' => json_encode($this->cart),
            'payment' => ucfirst($payment),
            'total_price' => $this->getCartTotal(),
        ];

        Transaction::create($this->transactionData);

        foreach ($this->cart as $item) {
            $product = Products::find($item['id']);
            if ($product) {
                $product->decrement('stock', $item['quantity']);
            }
        }

        $this->showConfirmationModal = false;

        Notification::make()
            ->title('Berhasil!')
            ->body('Transaksi Berhasil')
            ->success()
            ->send();


        $this->showSuccessModal = true;
    }

    private function findCartItemIndex($productId)
    {
        foreach ($this->cart as $index => $item) {
            if ($item['id'] == $productId) {
                return $index;
            }
        }
        return false;
    }

    public function test()
    {
        dd($this->transactionData['transaction_code']);
    }

    public function showInvoice($transaction_code)
    {
        $transaction = Transaction::where('transaction_code', '#' . $transaction_code)->firstOrFail();

        $items = json_decode($transaction->items, true);

        $store = ManageStore::first();

        $payment = '';

        if ($this->paymentMethod === 'transfer_bank') {
            $payment = $this->selectedBank;
        } else if ($this->paymentMethod === 'e_wallet') {
            $payment = $this->selectedEWallet;
        } else {
            $payment = $this->paymentMethod;
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice', [
            'transaction'      => $transaction,
            'items'            => $items,
            'store'            => $store,
            'transaction_code' => $transaction_code,
            'payment'          => $payment,
        ])
            ->setPaper([0, 0, 226.77, 400], 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled'      => true,
            ]);

        // Tentukan nama file PDF (misalnya "invoice-<kode>.pdf")
        $filename = "invoice-{$transaction_code}.pdf";

        // Stream download
        return response()->streamDownload(
            fn() => print($pdf->output()),
            $filename
        );
    }
}
