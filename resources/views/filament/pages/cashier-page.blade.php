<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Sidebar Kiri - Daftar Produk -->
        <div class="col-span-2 md:col-span-1 bg-white rounded-lg shadow">
            <div class="p-4">
                <!-- Search Bar -->
                <div class="mb-4">
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <x-heroicon-o-magnifying-glass class="w-5 h-5 text-gray-400" />
                        </div>
                        <input type="text" wire:model.debounce.300ms="search"
                            class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500"
                            placeholder="Cari Berdasar Nama/Kode">
                    </div>
                </div>

                <!-- Daftar Produk -->
                <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    @php
                        $products = App\Models\Products::get();
                    @endphp

                    @forelse ($products as $product)
                        <div wire:click="addToCart({{ $product->id }})"
                            class="bg-white border rounded-lg overflow-hidden cursor-pointer hover:shadow-md transition">
                            <div class="h-32 overflow-hidden">
                                <img src="{{ $product->image ? Storage::url($product->image) : asset('images/placeholder.jpg') }}"
                                    alt="{{ $product->name }}" class="w-full h-full object-cover">
                            </div>
                            <div class="p-2">
                                <h3 class="text-sm font-medium truncate">{{ $product->name }}</h3>
                                <p class="text-green-600 text-sm">
                                    Rp {{ number_format($product->price ?? 0, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center py-4 text-gray-500">
                            Tidak ada produk ditemukan
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Sidebar Kanan - Keranjang & Checkout -->
        <div class="col-span-1 bg-white rounded-lg shadow">
            <div class="p-4 h-full flex flex-col">
                <!-- Cart Items -->
                <div class="flex-grow overflow-y-auto mb-4">
                    @forelse ($cart ?? [] as $index => $item)
                        <div class="flex justify-between items-center py-2 border-b">
                            <div class="flex-1">
                                <div class="font-medium">{{ $item['name'] ?? 'Item' }}</div>
                                <div class="text-sm text-gray-500">
                                    {{ $item['quantity'] ?? 0 }} x Rp
                                    {{ number_format($item['price'] ?? 0, 0, ',', '.') }} =
                                    Rp {{ number_format($item['subtotal'] ?? 0, 0, ',', '.') }}
                                </div>
                                <div class="flex items-center mt-1 space-x-2">
                                    <button wire:click="decreaseQuantity({{ $index }})"
                                        class="text-gray-500 hover:text-gray-700 bg-gray-100 p-1 rounded">
                                        <x-heroicon-o-minus-small class="w-4 h-4" />
                                    </button>
                                    <input type="text" wire:model.debounce.300ms="cart.{{ $index }}.quantity"
                                        inputmode="numeric"
                                        wire:change="updateQuantity({{ $index }}, $event.target.value)"
                                        class="w-16 text-center border-gray-300 rounded text-sm" min="1"
                                        value="{{ $item['quantity'] ?? 1 }}">
                                    <button wire:click="increaseQuantity({{ $index }})"
                                        class="text-gray-500 hover:text-gray-700 bg-gray-100 p-1 rounded">
                                        <x-heroicon-o-plus-small class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                            <button wire:click="removeFromCart({{ $index }})"
                                class="text-red-500 hover:text-red-700 ml-4">
                                <x-heroicon-o-trash class="w-5 h-5" />
                            </button>
                        </div>
                    @empty
                        <div class="text-center text-gray-500 py-8">
                            Keranjang kosong
                        </div>
                    @endforelse
                </div>

                <!-- Cart Summary -->
                <div class="mt-auto">
                    <div class="flex items-center justify-between text-sm mb-4 border-b-2">
                        <span class="text-gray-600">Total Item:</span>
                        <span>{{ $this->getCartCount() ?? 0 }} Item</span>
                    </div>

                    <!-- Pilihan Metode Pembayaran -->
                    <div class="rounded-md border-b-2 mb-3">
                        <h2 class="font-semibold mb-2">Metode Pembayaran</h2>

                        <!-- Loop Hanya Metode yang Diaktifkan Admin -->
                        <div class="flex items-center space-x-4 mb-3">
                            @foreach ($availablePaymentMethods as $value => $label)
                                <label
                                    class="relative flex items-center px-4 py-3 rounded-md border cursor-pointer transition-colors
                                    {{ $paymentMethod === $value ? 'border-blue-500 text-black font-bold border-2' : 'border-gray-600 text-gray-400' }}"
                                    onclick="this.querySelector('input').click()">
                                    <span>{{ $label }}</span>

                                    <!-- Radio -->
                                    <input type="radio" wire:model="paymentMethod" name="paymentMethod"
                                        value="{{ $value }}" class="hidden" wire:change="$refresh" />

                                    <!-- Centang jika terpilih -->
                                    @if ($paymentMethod === $value)
                                        <div
                                            class="absolute top-1 right-1 w-4 h-4 bg-blue-500 rounded-full flex items-center justify-center">
                                            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                    d="M5 13l4 4L19 7" />
                                            </svg>
                                        </div>
                                    @endif
                                </label>
                            @endforeach
                        </div>

                        <!-- Jika E-Wallet dipilih, tampilkan eWallets dari DB -->
                        @if ($paymentMethod === 'e_wallet')
                            <div class="mt-4 border rounded-md p-4">
                                <h3 class="font-medium mb-3">Select E-Wallet</h3>
                                @if (count($eWallets) > 0)
                                    <div class="grid grid-cols-1 gap-3">
                                        @foreach ($eWallets as $ewallet)
                                            <label class="flex items-center space-x-2 cursor-pointer">
                                                <input type="radio" wire:model="selectedEWallet"
                                                    value="{{ $ewallet['provider'] ?? '' }}"
                                                    class="form-radio h-4 w-4 text-blue-500" />
                                                <span>
                                                    {{ strtoupper($ewallet['provider'] ?? '') }}
                                                    @if (!empty($ewallet['phone_number']))
                                                        ({{ $ewallet['phone_number'] }})
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-sm text-gray-500">Tidak ada e-wallet terdaftar.</p>
                                @endif
                            </div>
                        @endif

                        <!-- Jika Bank Transfer dipilih, tampilkan bankAccounts dari DB -->
                        @if ($paymentMethod === 'transfer_bank')
                            <div class="mt-4 border rounded-md p-4">
                                <h3 class="font-medium mb-3">Select Bank</h3>
                                @if (count($bankAccounts) > 0)
                                    <div class="grid grid-cols-1 gap-3">
                                        @foreach ($bankAccounts as $bank)
                                            <label class="flex items-center space-x-2 cursor-pointer">
                                                <input type="radio" wire:model="selectedBank"
                                                    value="{{ $bank['bank_name'] ?? '' }}"
                                                    class="form-radio h-4 w-4 text-blue-500" />
                                                <span>
                                                    {{ $bank['bank_name'] ?? '' }}
                                                    @if (!empty($bank['account_number']))
                                                        ({{ $bank['account_number'] }})
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-sm text-gray-500">Tidak ada bank terdaftar.</p>
                                @endif
                            </div>
                        @endif
                    </div>


                    <!-- Tombol & Total -->
                    <div class="flex justify-between gap-2">
                        <button
                            class="flex-1 py-2 px-4 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                            Simpan Pesanan (ctrl+k)
                        </button>
                        <div class="flex-1 flex">
                            <div class="flex-1 bg-green-500 py-2 px-4 rounded-l-lg flex items-center justify-center">
                                <span class="text-lg font-bold text-white">
                                    Rp {{ number_format($this->getCartTotal() ?? 0, 0, ',', '.') }}
                                </span>
                            </div>
                            <button wire:click="checkout"
                                class="bg-green-600 py-2 px-4 rounded-r-lg text-white hover:bg-green-700">
                                BAYAR
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Wrapper modal (disembunyikan secara default) -->
    <div x-data="{ open: @entangle('showConfirmationModal') }" x-show="open" x-transition class="fixed inset-0 z-50 flex items-center justify-center"
        style="display: none;">
        <!-- Latar belakang -->
        <div class="absolute inset-0 bg-black bg-opacity-50" @click="open = false"></div>

        <!-- Konten Modal -->
        <div class="relative z-10 w-full max-w-md bg-white p-6 rounded shadow text-gray-800">
            <h2 class="text-xl font-bold mb-4">Konfirmasi Pesanan</h2>

            <!-- Rincian item -->
            <table class="w-full mb-4 border">
                <thead>
                    <tr class="border-b">
                        <th class="py-2 px-2">Item</th>
                        <th class="py-2 px-2">Qty</th>
                        <th class="py-2 px-2">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $total = 0;
                    @endphp
                    @forelse($cart as $item)
                        @php
                            $subtotal = $item['price'] * $item['quantity'];
                            $total += $subtotal;
                        @endphp
                        <tr class="border-b">
                            <td class="py-2 px-2">{{ $item['name'] }}</td>
                            <td class="py-2 px-2 text-center">{{ $item['quantity'] }}</td>
                            <td class="py-2 px-2">
                                Rp {{ number_format($subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-4 text-center text-gray-500">
                                Keranjang kosong
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <!-- Metode Pembayaran -->
            <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                <h3 class="font-medium mb-2">Metode Pembayaran</h3>

                @if ($paymentMethod === 'cash')
                    <div class="flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500 mr-2" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z" />
                        </svg>
                        <span>Tunai</span>
                    </div>
                @elseif($paymentMethod === 'transfer_bank')
                    <div class="flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500 mr-2" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                        <span>Transfer Bank</span>
                    </div>

                    @if (isset($selectedBank))
                        <div class="mt-2 p-3 bg-white rounded border">
                            <div class="flex items-center">
                                <div>
                                    <p class="font-medium">{{ $selectedBank ?? 'Bank' }}</p>
                                    @foreach ($bankAccounts as $bank)
                                        @if ($bank['bank_name'] == $selectedBank)
                                            <div class="flex text-sm bg-gray-50 p-2 rounded">
                                                <p>{{ $bank['account_number'] }}</p>
                                                <button type="button" class="text-blue-600 hover:text-blue-800 ml-2"
                                                    onclick="navigator.clipboard.writeText('{{ $bank['account_number'] }}')">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18"
                                                        height="18" viewBox="0 0 24 24" fill="none"
                                                        stroke="#000000" stroke-width="2" stroke-linecap="round"
                                                        stroke-linejoin="round" class="hover:border-gray-100">
                                                        <rect x="9" y="9" width="13" height="13"
                                                            rx="2" ry="2"></rect>
                                                        <path
                                                            d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1">
                                                        </path>
                                                    </svg>
                                                </button>
                                            </div>
                                        @endif
                                    @endforeach

                                </div>
                            </div>
                        </div>
                    @endif
                @elseif($paymentMethod === 'e_wallet')
                    <div class="flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500 mr-2" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span>E-Wallet</span>
                    </div>

                    @if (isset($selectedWallet))
                        <div class="mt-2 p-3 bg-white rounded border">
                            <div class="flex items-center">
                                <div>
                                    <p class="font-medium">{{ $selectedWallet['provider'] ?? 'E-Wallet' }}</p>
                                    <p class="text-sm">{{ $selectedWallet['phone_number'] ?? '' }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            </div>

            <!-- Total -->
            <div class="text-right font-bold mb-4">
                Total: Rp {{ number_format($total, 0, ',', '.') }}
            </div>

            <!-- Tombol Aksi -->
            <div class="flex justify-end space-x-3">
                <button class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300" @click="open = false">
                    Batal
                </button>
                <button class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700" wire:click="placeOrder">
                    Order
                </button>
            </div>
        </div>
    </div>

    <div x-data="{
        open: @entangle('showSuccessModal'),
        transactionData: @entangle('transactionData')
    }">
        <!-- Contoh tombol manual (opsional) untuk testing -->
        <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600"
            x-on:click="
            // Contoh uji coba manual: set open = true
            // transactionData = {
            //     transaction_code: '#242658',
            //     date: '07/10/2024',
            //     paymentMethod: 'Google Pay',
            //     total: '$480',
            //     email: 'kc@cactus.co'
            // };
            open = true;
        ">
            Tampilkan Modal (Testing)
        </button>

        <!-- Modal Overlay -->
        <div x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <!-- Modal Card -->
            <div class="bg-white rounded-lg shadow-lg w-full max-w-sm mx-2 p-6 relative"
                x-transition:enter="transition ease-out duration-300 transform"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-200 transform"
                x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
                <!-- Tombol Close (X) -->
                <button class="absolute top-3 right-3 text-gray-400 hover:text-gray-600" x-on:click="open = false">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Ikon & Judul -->
                <div class="flex flex-col items-center mb-4">
                    <!-- Ikon centang -->
                    <svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 48 48">
                        <path fill="#c8e6c9" d="M44,24c0,11-9,20-20,20S4,35,4,24S13,4,24,4S44,13,44,24z"></path>
                        <polyline fill="none" stroke="#4caf50" stroke-miterlimit="10" stroke-width="4"
                            points="14,24 21,31 36,16">
                        </polyline>
                    </svg>
                    <h2 class="text-lg font-bold">Transaksi Berhasil</h2>
                    <!-- Order number -->
                    <p class="text-sm text-gray-600" x-text="`Order number ${transactionData.transaction_code}`">
                    </p>
                </div>

                <!-- Detail Transaksi -->
                <div class="mb-4 border-t pt-4">
                    <table class="w-full text-sm text-gray-700">
                        <tbody>
                            <tr class="flex justify-between py-1">
                                <td class="font-medium">Tanggal Transaksi</td>
                                <td x-text="transactionData.date"></td>
                            </tr>
                            <tr class="flex justify-between py-1">
                                <td class="font-medium">Metode Pembayaran</td>
                                <td x-text="transactionData.payment"></td>
                            </tr>
                            <tr class="flex justify-between py-1">
                                <td class="font-medium">Total Pembelian</td>
                                <td x-text="`Rp. ${transactionData.total_price}`"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-center mb-6">
                    <a href="#" x-on:click="open = false"
                        class="inline-block mr-2 border border-green-400 text-green-600 px-4 py-2 rounded 
       hover:bg-green-400 hover:text-white transition">
                        Transaksi Baru
                    </a>

                    <!-- Tombol View Invoice -->
                    <a :href="`/download-invoice/${transactionData.transaction_code.replace('#', '')}`"
                        class="inline-block bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">
                        Lihat Struk
                    </a>
                </div>

                <!-- Info Perusahaan (opsional) -->
                @php
                    $store = App\Models\ManageStore::first();
                @endphp
                <div class="text-center text-xs text-gray-500">
                    <p>{{ $store->store_name }}</p>
                    <p>{{ $store->store_address }}</p>
                    {{-- <p>hello@hellotech.com | +89 45 21 85 27</p> --}}
                </div>
            </div>
        </div>
    </div>


    <!-- Success Message -->
    @if (session()->has('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
            class="fixed bottom-4 right-4 bg-green-500 text-white p-4 rounded-lg shadow-lg">
            {{ session('success') }}
        </div>
    @endif


</x-filament-panels::page>
