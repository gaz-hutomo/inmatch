<x-user-layout>
    <div x-data="{
        activeMedia: null,
        mediaType: null,
        showPaymentModal: false,
        selectedPayment: null,
        paymentStep: 1,
        showReportModal: false,
        qrSeconds: 900,
        qrInterval: null,
        copiedText: null,
        startQrTimer() {
            if (this.qrInterval) clearInterval(this.qrInterval);
            this.qrSeconds = 900;
            this.qrInterval = setInterval(() => {
                if (this.qrSeconds > 0) {
                    this.qrSeconds--;
                } else {
                    clearInterval(this.qrInterval);
                    this.qrInterval = null;
                }
            }, 1000);
        },
        stopQrTimer() {
            if (this.qrInterval) {
                clearInterval(this.qrInterval);
                this.qrInterval = null;
            }
        },
        formatTime(seconds) {
            const m = Math.floor(seconds / 60);
            const s = seconds % 60;
            return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        },
        openPayment(method = null) {
            this.showPaymentModal = true;
            this.paymentStep = method ? 2 : 1;
            this.selectedPayment = method;
            if (method && !method.startsWith('Transfer')) {
                this.startQrTimer();
            }
        },
        closePayment() {
            this.showPaymentModal = false;
            this.stopQrTimer();
            setTimeout(() => {
                this.paymentStep = 1;
                this.selectedPayment = null;
            }, 300);
        },
        selectMethod(method) {
            this.selectedPayment = method;
            this.paymentStep = 2;
            if (!method.startsWith('Transfer')) {
                this.startQrTimer();
            } else {
                this.stopQrTimer();
            }
        },
        backToStep1() {
            this.paymentStep = 1;
            this.stopQrTimer();
        },
        copyRekening(text) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
                this.copiedText = text;
                setTimeout(() => { this.copiedText = null; }, 2000);
            }
        }
    }">
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-2xl text-gray-900 leading-tight">
                {{ __('Ruang Diskusi & Negosiasi Proyek') }}
            </h2>
            <a href="{{ (auth()->user()->hasRole('client') || auth()->user()->hasRole('vendor')) ? route('client.collaborations') : route('creator.collaborations') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-lg text-sm transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Kembali ke Proyek
            </a>
        </div>
    </x-slot>

    @php
        $isClient = auth()->user()->hasRole('client') || auth()->user()->hasRole('vendor');
        $isVendor = $isClient;
        $partner = $isClient ? ($endorsement->creator ?? $endorsement->influencer) : ($endorsement->client ?? $endorsement->vendor);
        $partnerAvatar = $partner && $partner->profile && $partner->profile->avatar ? $partner->profile->avatar_url : null;
    @endphp

    <div class="p-8 max-w-7xl mx-auto flex flex-col lg:flex-row gap-6 items-start">
        <!-- Offer Box -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 w-full lg:w-[350px] shrink-0 sticky top-6">
            <div class="flex items-center gap-2 mb-6 text-indigo-600 font-bold text-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> 
                Offer Box
            </div>

            <div class="space-y-5 text-sm">
                <div>
                    <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Mitra Proyek</p>
                    <p class="font-bold text-gray-900 text-base">{{ $partner->name ?? 'Partner' }}</p>
                </div>

                <div>
                    <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Deskripsi Kebutuhan Proyek</p>
                    <div class="bg-gray-50 p-3 rounded-lg text-gray-700">
                        {{ $endorsement->description }}
                    </div>
                </div>

                <div>
                    <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-2">Status Proyek</p>
                    <span class="px-3 py-1 rounded-full text-xs font-bold inline-block
                        {{ $endorsement->status == 'pending' ? 'bg-yellow-100 text-yellow-700' : '' }}
                        {{ $endorsement->status == 'accepted' ? 'bg-indigo-100 text-indigo-700' : '' }}
                        {{ $endorsement->status == 'active' ? 'bg-purple-100 text-purple-700' : '' }}
                        {{ $endorsement->status == 'rejected' ? 'bg-red-100 text-red-700' : '' }}
                        {{ $endorsement->status == 'completed' ? 'bg-green-100 text-green-700' : '' }}
                    ">
                        {{ ucfirst($endorsement->status) }}
                    </span>
                </div>

                <div class="bg-indigo-50/50 p-4 rounded-xl border border-indigo-100 text-center">
                    <p class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">Tawaran Harga Saat Ini</p>
                    <p class="font-bold text-2xl text-indigo-900">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</p>
                </div>

                <hr class="border-gray-100">

                <!-- Vendor: Negotiate Price -->
                @if($isVendor && $endorsement->status === 'pending')
                    <form action="{{ route('collaborations.price', $endorsement->id) }}" method="POST">
                        @csrf
                        <label class="block text-xs text-gray-700 font-bold mb-1">Ubah Tawaran Harga (Rp)</label>
                        <input type="number" name="offered_price" value="{{ floor($endorsement->offered_price) }}" min="0" class="w-full border-gray-300 rounded-lg focus:border-indigo-500 focus:ring-indigo-500 mb-3" required>
                        <button type="submit" class="w-full px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg transition-colors text-sm">
                            Update Tawaran Harga
                        </button>
                    </form>
                @endif

                <!-- Influencer: Accept/Reject Offer -->
                @if(!$isVendor && $endorsement->status === 'pending')
                    <div class="flex gap-2 w-full mb-4">
                        <form action="{{ route('collaborations.accept', $endorsement->id) }}" method="POST" class="flex-1 m-0">
                            @csrf
                            <button type="submit" class="w-full px-4 py-2 bg-green-500 hover:bg-green-600 text-white font-bold rounded-xl transition-colors text-sm">
                                Terima Tawaran
                            </button>
                        </form>
                        <form action="{{ route('collaborations.reject', $endorsement->id) }}" method="POST" class="flex-1 m-0">
                            @csrf
                            <button type="submit" class="w-full px-4 py-2 bg-red-50 hover:bg-red-100 text-red-600 font-bold rounded-xl transition-colors text-sm border border-red-200">
                                Tolak
                            </button>
                        </form>
                    </div>

                    <form action="{{ route('collaborations.price', $endorsement->id) }}" method="POST">
                        @csrf
                        <label class="block text-xs text-gray-700 font-bold mb-1">Tawarkan Ulang / Counter Price (Rp)</label>
                        <input type="number" name="offered_price" value="{{ floor($endorsement->offered_price) }}" min="0" class="w-full border-gray-300 rounded-lg focus:border-pink-500 focus:ring-pink-500 mb-3" required>
                        <button type="submit" class="w-full px-4 py-2 bg-pink-600 hover:bg-pink-700 text-white font-bold rounded-lg transition-colors text-sm">
                            Ajukan Counter Price
                        </button>
                    </form>
                @endif

                <!-- Vendor: Pay -->
                @if($isVendor && $endorsement->status === 'accepted')
                    <button type="button" @click="openPayment()" class="w-full px-4 py-3.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-black rounded-xl transition-all shadow-md shadow-indigo-500/25 hover:shadow-indigo-500/40 hover:-translate-y-0.5 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Lakukan Pembayaran
                    </button>
                @endif

                <!-- Active status buttons -->
                @if($endorsement->status === 'active')
                    @if($isVendor)
                        @if(!$endorsement->vendor_completed_at)
                            <form action="{{ route('collaborations.complete', $endorsement->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full px-4 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition-colors shadow-sm">
                                    Selesaikan Proyek
                                </button>
                            </form>
                        @else
                            <div class="w-full px-4 py-3 bg-gray-100 text-gray-500 font-bold rounded-xl text-center border border-gray-200">
                                Menunggu Creator Menyelesaikan...
                            </div>
                        @endif
                    @else
                        @if(!$endorsement->influencer_completed_at)
                            <form action="{{ route('collaborations.complete', $endorsement->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full px-4 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition-colors shadow-sm">
                                    Selesaikan Proyek
                                </button>
                            </form>
                        @else
                            <div class="w-full px-4 py-3 bg-gray-100 text-gray-500 font-bold rounded-xl text-center border border-gray-200">
                                Menunggu Client Menyelesaikan...
                            </div>
                        @endif
                    @endif
                @endif

                <!-- Ratings Section for Completed Collaborations -->
                @if($endorsement->status === 'completed')
                    <div class="bg-blue-50 p-4 rounded-xl border border-blue-100 text-center">
                        <p class="font-bold text-blue-900 mb-2">Proyek Selesai 🎉</p>
                        
                        @if($endorsement->rating)
                            <div class="bg-white p-3 rounded-lg border border-blue-100">
                                <p class="text-xs text-gray-500 font-bold uppercase mb-1">Penilaian Anda</p>
                                <div class="text-yellow-400 text-lg mb-1">
                                    {{ str_repeat('⭐', $endorsement->rating->score) }} {{ $endorsement->rating->score }}/5
                                </div>
                                <p class="text-sm text-gray-700 italic">"{{ $endorsement->rating->comment }}"</p>
                            </div>
                        @elseif($isVendor)
                            <form action="{{ route('collaborations.rate', $endorsement->id) }}" method="POST" class="mt-3 text-left">
                                @csrf
                                <label class="block text-xs text-gray-700 font-bold mb-1">Berikan Penilaian (1-5)</label>
                                <select name="score" class="w-full border-gray-300 rounded-lg focus:border-indigo-500 focus:ring-indigo-500 mb-2" required>
                                    <option value="5">⭐⭐⭐⭐⭐ (5/5)</option>
                                    <option value="4">⭐⭐⭐⭐ (4/5)</option>
                                    <option value="3">⭐⭐⭐ (3/5)</option>
                                    <option value="2">⭐⭐ (2/5)</option>
                                    <option value="1">⭐ (1/5)</option>
                                </select>
                                <label class="block text-xs text-gray-700 font-bold mb-1">Catatan</label>
                                <textarea name="comment" rows="2" class="w-full border-gray-300 rounded-lg focus:border-indigo-500 focus:ring-indigo-500 mb-3" placeholder="Pekerjaan bagus..."></textarea>
                                <button type="submit" class="w-full px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white font-bold rounded-lg transition-colors text-sm">
                                    Kirim Penilaian
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                <!-- Report Issue Button -->
                <div class="pt-4 border-t border-gray-100 text-center">
                    <button type="button" @click="showReportModal = true" class="text-xs text-red-500 hover:text-red-700 font-semibold flex items-center justify-center gap-1.5 mx-auto transition-colors">
                        <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Laporkan Kendala Proyek
                    </button>
                </div>

            </div>
        </div>

        <!-- Chat Area -->
        <div class="flex-1 bg-white rounded-2xl shadow-sm border border-gray-100 flex flex-col h-[700px] w-full">
            <!-- Chat Header -->
            <div class="p-4 border-b border-gray-100 flex items-center gap-4 bg-white rounded-t-2xl">
                @if($partnerAvatar)
                    <img src="{{ $partnerAvatar }}" class="w-10 h-10 rounded-full object-cover">
                @else
                    <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold">
                        {{ strtoupper(substr($partner->name, 0, 1)) }}
                    </div>
                @endif
                <div>
                    <h3 class="font-bold text-gray-900">{{ $partner->name }}</h3>
                    <p class="text-xs text-gray-500">{{ ucfirst($partner->roles->first()->name ?? '') }}</p>
                </div>
            </div>

            <!-- Chat Messages -->
            <div class="flex-1 p-6 overflow-y-auto space-y-6 bg-gray-50/50 flex flex-col" id="chat-container">
                @forelse($endorsement->chats as $chat)
                    @if($chat->is_system)
                        <!-- System Message -->
                        <div class="flex justify-center w-full">
                            @if(str_starts_with($chat->message, 'RECEIPT|'))
                                @php
                                    $parts = explode('|', $chat->message);
                                @endphp
                                {{-- ─── Professional Receipt Bubble ─── --}}
                                <div class="rounded-2xl overflow-hidden max-w-xs w-full shadow-lg" style="background: white; border: 1px solid #e2e8f0;">
                                    {{-- Header --}}
                                    <div style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #9333ea 100%); padding: 1rem 1.25rem; position: relative; overflow: hidden;">
                                        <div style="position:absolute;top:-20px;right:-20px;width:80px;height:80px;background:rgba(255,255,255,0.08);border-radius:50%;"></div>
                                        <div class="flex items-center gap-2 mb-2">
                                            <div style="width:28px;height:28px;background:rgba(255,255,255,0.2);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:0.8rem;">✨</div>
                                            <div>
                                                <div style="font-size:0.65rem;color:rgba(255,255,255,0.7);font-weight:600;letter-spacing:0.08em;">INMATCH</div>
                                                <div style="font-size:0.7rem;color:white;font-weight:700;letter-spacing:0.04em;">STRUK PEMBAYARAN</div>
                                            </div>
                                            <div class="ml-auto" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);border-radius:999px;padding:0.15rem 0.5rem;font-size:0.6rem;color:white;font-weight:700;">✓ LUNAS</div>
                                        </div>
                                        <div style="font-size:1.3rem;font-weight:800;color:white;letter-spacing:-0.01em;">Rp {{ number_format($parts[3] ?? 0, 0, ',', '.') }}</div>
                                    </div>

                                    {{-- Body --}}
                                    <div style="padding: 0.9rem 1.1rem; background:#fafafa;">
                                        <div style="display:flex;flex-direction:column;gap:0.45rem;">
                                            <div class="flex items-center justify-between">
                                                <span style="font-size:0.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;">No. Transaksi</span>
                                                <span style="font-size:0.7rem;color:#4f46e5;font-weight:700;font-family:monospace;">{{ $parts[1] ?? '-' }}</span>
                                            </div>
                                            <div style="border-top:1px dashed #e2e8f0;"></div>
                                            <div class="flex items-center justify-between">
                                                <span style="font-size:0.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;">Project</span>
                                                <span style="font-size:0.7rem;color:#374151;font-weight:500;">{{ Str::limit($parts[2] ?? '-', 22) }}</span>
                                            </div>
                                            <div style="border-top:1px dashed #e2e8f0;"></div>
                                            <div class="flex items-center justify-between">
                                                <span style="font-size:0.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;">Metode</span>
                                                <span style="font-size:0.7rem;color:#059669;font-weight:700;">{{ $parts[4] ?? '-' }}</span>
                                            </div>
                                            <div style="border-top:1px dashed #e2e8f0;"></div>
                                            <div class="flex items-center justify-between">
                                                <span style="font-size:0.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;">Status</span>
                                                <span style="font-size:0.65rem;background:#dcfce7;color:#15803d;font-weight:700;padding:0.15rem 0.5rem;border-radius:999px;">✓ LUNAS / BERHASIL</span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Footer --}}
                                    <div style="padding: 0.65rem 1.1rem; background:white; border-top: 1px solid #f1f5f9;">
                                        <a href="{{ route('collaborations.receipt', $endorsement->id) }}" target="_blank"
                                           style="display:flex;align-items:center;justify-content:center;gap:0.4rem;width:100%;text-align:center;padding:0.5rem 0;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:white;font-size:0.72rem;font-weight:700;border-radius:10px;text-decoration:none;transition:opacity 0.2s;"
                                           onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                                            🖨️ &nbsp;Lihat & Cetak Struk
                                        </a>
                                    </div>
                                </div>
                            @else
                                <div class="bg-gray-200/60 text-gray-600 text-xs text-center rounded-xl px-4 py-3 max-w-lg border border-gray-200 shadow-sm">
                                    <p class="whitespace-pre-wrap leading-relaxed">{{ $chat->message }}</p>
                                    <span class="block mt-1 text-[10px] text-gray-400">{{ $chat->created_at->format('H:i') }}</span>
                                </div>
                            @endif
                        </div>
                    @else
                        @if($chat->sender_id === auth()->id())
                            <!-- My Message -->
                            <div class="flex flex-col items-end">
                                <div class="{{ $isVendor ? 'bg-indigo-600' : 'bg-pink-600' }} text-white rounded-2xl rounded-tr-sm px-5 py-3 max-w-[80%] shadow-sm flex flex-col gap-2">
                                    @if($chat->attachment_path)
                                        @if($chat->attachment_type === 'image')
                                            <img src="{{ asset('storage/' . $chat->attachment_path) }}" @click="activeMedia = '{{ asset('storage/' . $chat->attachment_path) }}'; mediaType = 'image'" class="rounded-lg max-w-full h-auto max-h-60 object-cover cursor-pointer">
                                        @elseif($chat->attachment_type === 'video')
                                            <video src="{{ asset('storage/' . $chat->attachment_path) }}" class="rounded-lg max-w-full h-auto max-h-60 object-cover cursor-pointer" controls></video>
                                        @endif
                                    @endif
                                    @if($chat->message)
                                        <p class="whitespace-pre-wrap">{{ $chat->message }}</p>
                                    @endif
                                </div>
                                <span class="text-[10px] text-gray-400 mt-1 font-medium">{{ $chat->created_at->format('H:i') }}</span>
                            </div>
                        @else
                            <!-- Partner Message -->
                            <div class="flex flex-col items-start">
                                <span class="text-[10px] text-gray-400 mb-1 ml-1 font-medium">{{ $chat->sender->name }}</span>
                                <div class="bg-white text-gray-800 border border-gray-200 rounded-2xl rounded-tl-sm px-5 py-3 max-w-[80%] shadow-sm flex flex-col gap-2">
                                    @if($chat->attachment_path)
                                        @if($chat->attachment_type === 'image')
                                            <img src="{{ asset('storage/' . $chat->attachment_path) }}" @click="activeMedia = '{{ asset('storage/' . $chat->attachment_path) }}'; mediaType = 'image'" class="rounded-lg max-w-full h-auto max-h-60 object-cover cursor-pointer">
                                        @elseif($chat->attachment_type === 'video')
                                            <video src="{{ asset('storage/' . $chat->attachment_path) }}" class="rounded-lg max-w-full h-auto max-h-60 object-cover cursor-pointer" controls></video>
                                        @endif
                                    @endif
                                    @if($chat->message)
                                        <p class="whitespace-pre-wrap">{{ $chat->message }}</p>
                                    @endif
                                </div>
                                <span class="text-[10px] text-gray-400 mt-1 ml-1 font-medium">{{ $chat->created_at->format('H:i') }}</span>
                            </div>
                        @endif
                    @endif
                @empty
                    <div class="flex-1 flex items-center justify-center text-center">
                        <div>
                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                            </div>
                            <p class="text-gray-500 font-medium">Belum ada pesan.</p>
                            <p class="text-sm text-gray-400 mt-1">Mulai percakapan untuk bernegosiasi.</p>
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- Chat Input -->
            <div class="p-4 border-t border-gray-100 bg-white rounded-b-2xl relative">
                @error('message')
                    <div class="absolute -top-10 left-4 bg-red-100 text-red-600 text-xs px-3 py-1.5 rounded-lg shadow-sm border border-red-200">
                        {{ $message }}
                    </div>
                @enderror
                <form action="{{ route('collaborations.chat', $endorsement->id) }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-3 m-0" x-data="{ fileName: '' }">
                    @csrf
                    <input type="file" name="attachment" id="chat_attachment" class="hidden" accept="image/*,video/*" x-on:change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                    <button type="button" onclick="document.getElementById('chat_attachment').click()" class="p-2.5 text-gray-400 hover:text-gray-600 bg-gray-100 rounded-full transition-colors shrink-0 relative">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                        <span x-show="fileName" class="absolute -top-1 -right-1 flex h-3 w-3" x-cloak>
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-indigo-500"></span>
                        </span>
                    </button>
                    <div class="flex-1 relative flex items-center border border-gray-200 rounded-full bg-white px-5 py-3 shadow-sm focus-within:ring-1 focus-within:ring-indigo-500 focus-within:border-indigo-500 overflow-hidden">
                        <div x-show="fileName" class="absolute left-4 bg-gray-100 px-3 py-1 rounded-full text-xs text-gray-700 font-medium truncate max-w-[150px] z-10" x-text="fileName" x-cloak></div>
                        <input type="text" name="message" class="w-full border-none p-0 focus:ring-0 bg-transparent text-sm relative z-0" placeholder="Tulis pesan..." autocomplete="off" :class="fileName ? 'ml-40' : ''">
                    </div>
                    <button type="submit" class="p-2 {{ $isVendor ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-pink-600 hover:bg-pink-700' }} text-white rounded-full w-12 h-12 flex items-center justify-center font-bold shadow-md transition-colors shrink-0">
                        <svg class="w-5 h-5 ml-[-2px]" fill="currentColor" viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Media Modal -->
    <div x-show="activeMedia" class="fixed inset-0 z-50 flex items-center justify-center bg-black/90" x-transition.opacity x-cloak>
        <button @click="activeMedia = null; mediaType = null" class="absolute top-6 right-6 text-white hover:text-gray-300">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
        <div class="max-w-5xl max-h-[90vh] p-4 flex items-center justify-center">
            <template x-if="mediaType === 'image'">
                <img :src="activeMedia" class="max-w-full max-h-[85vh] rounded-lg shadow-2xl object-contain">
            </template>
            <template x-if="mediaType === 'video'">
                <video :src="activeMedia" class="max-w-full max-h-[85vh] rounded-lg shadow-2xl" controls autoplay></video>
            </template>
        </div>
    </div>

    <!-- Payment Modal (Smooth Backdrop + Modal Card) -->
    <div x-show="showPaymentModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="min-h-full flex items-center justify-center p-4 text-center sm:p-6">
            <!-- Smooth Backdrop -->
            <div x-show="showPaymentModal"
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-950/65 backdrop-blur-md transition-opacity"
                 @click="closePayment()">
            </div>

            <!-- Modal Content Card -->
            <div x-show="showPaymentModal"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative bg-white rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden z-10 text-left my-8 border border-gray-100"
                 @click.stop>

                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-indigo-600 via-indigo-700 to-purple-600 p-6 text-white relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-44 h-44 bg-white/10 rounded-full -translate-y-16 translate-x-16 pointer-events-none blur-sm"></div>
                    <div class="absolute bottom-0 left-0 w-36 h-36 bg-purple-500/20 rounded-full translate-y-12 -translate-x-12 pointer-events-none blur-sm"></div>

                    <div class="relative z-10 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <!-- Breadcrumb steps with smooth transition -->
                            <div class="flex items-center gap-2" x-show="paymentStep === 1">
                                <div class="w-6 h-6 rounded-full bg-white text-indigo-600 flex items-center justify-center text-xs font-black shadow-sm">1</div>
                                <span class="text-white font-bold text-sm tracking-wide">Metode</span>
                                <svg class="w-4 h-4 text-white/50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                <div class="w-6 h-6 rounded-full bg-white/20 text-white/70 flex items-center justify-center text-xs font-black">2</div>
                                <span class="text-white/60 font-medium text-sm">Bayar</span>
                            </div>
                            <div class="flex items-center gap-2" x-show="paymentStep === 2">
                                <div class="w-6 h-6 rounded-full bg-white/30 text-white flex items-center justify-center text-xs font-black cursor-pointer hover:bg-white/40 transition-colors" @click="backToStep1()">1</div>
                                <span class="text-white/70 font-medium text-sm cursor-pointer hover:text-white transition-colors" @click="backToStep1()">Metode</span>
                                <svg class="w-4 h-4 text-white/50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                <div class="w-6 h-6 rounded-full bg-white text-indigo-600 flex items-center justify-center text-xs font-black shadow-sm">2</div>
                                <span class="text-white font-bold text-sm tracking-wide">Bayar</span>
                            </div>
                        </div>
                        <button @click="closePayment()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center transition-all hover:rotate-90">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="relative z-10 mt-4">
                        <p class="text-indigo-200 text-xs font-bold uppercase tracking-widest mb-1" x-text="paymentStep === 1 ? 'Langkah 1 dari 2' : 'Langkah 2 dari 2'"></p>
                        <h3 class="text-2xl font-black text-white tracking-tight" x-text="paymentStep === 1 ? 'Pilih Metode Pembayaran' : 'Detail Pembayaran'"></h3>
                    </div>
                </div>

                <!-- Amount Banner -->
                <div class="bg-indigo-50/80 border-b border-indigo-100 px-6 py-3.5 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <span class="text-indigo-800 font-semibold text-xs tracking-wide">Total Pembayaran</span>
                    </div>
                    <span class="text-indigo-950 font-black text-lg tracking-tight">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</span>
                </div>

                <div class="p-6">
                    <!-- STEP 1: Select Method (Smooth Fade + Slide) -->
                    <div x-show="paymentStep === 1"
                         x-transition:enter="transition ease-out duration-300 transform"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0">

                        <!-- E-Wallet Section -->
                        <div class="flex items-center justify-between mb-3">
                            <p class="text-xs font-black text-gray-400 uppercase tracking-widest">Dompet Digital (E-Wallet & QRIS)</p>
                            <span class="text-[10px] text-indigo-600 font-bold bg-indigo-50 px-2 py-0.5 rounded-full">Proses Cepat</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5 mb-5">
                            <!-- QRIS -->
                            <button @click="selectMethod('QRIS')" class="flex items-center gap-3 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-indigo-500 hover:bg-indigo-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-gray-900 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM3 14h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zM14 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zm-2 9h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm0 2h-2v2h2v2h2v-2h-2v-2zm0 4h2v2h-2v-2zm-6-4h2v2h-2v-2zm0 4h2v2h-2v-2zm-2-2h2v2h-2v-2z"/></svg>
                                </div>
                                <div>
                                    <p class="font-black text-gray-800 text-sm group-hover:text-indigo-700">QRIS</p>
                                    <p class="text-[10px] text-gray-400">Scan semua e-wallet</p>
                                </div>
                            </button>
                            <!-- GoPay -->
                            <button @click="selectMethod('GoPay')" class="flex items-center gap-3 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-green-500 hover:bg-green-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-emerald-500 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <span class="text-white font-black text-xs">Go</span>
                                </div>
                                <div>
                                    <p class="font-black text-gray-800 text-sm group-hover:text-emerald-700">GoPay</p>
                                    <p class="text-[10px] text-gray-400">Gojek e-wallet</p>
                                </div>
                            </button>
                            <!-- OVO -->
                            <button @click="selectMethod('OVO')" class="flex items-center gap-3 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-purple-500 hover:bg-purple-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-purple-600 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <span class="text-white font-black text-xs">OVO</span>
                                </div>
                                <div>
                                    <p class="font-black text-gray-800 text-sm group-hover:text-purple-700">OVO</p>
                                    <p class="text-[10px] text-gray-400">OVO digital wallet</p>
                                </div>
                            </button>
                            <!-- Dana -->
                            <button @click="selectMethod('DANA')" class="flex items-center gap-3 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-blue-500 hover:bg-blue-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-sky-500 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <span class="text-white font-black text-xs">D</span>
                                </div>
                                <div>
                                    <p class="font-black text-gray-800 text-sm group-hover:text-sky-700">DANA</p>
                                    <p class="text-[10px] text-gray-400">DANA e-wallet</p>
                                </div>
                            </button>
                            <!-- ShopeePay -->
                            <button @click="selectMethod('ShopeePay')" class="flex items-center gap-3 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-orange-500 hover:bg-orange-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-orange-500 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <span class="text-white font-black text-xs">SP</span>
                                </div>
                                <div>
                                    <p class="font-black text-gray-800 text-sm group-hover:text-orange-700">ShopeePay</p>
                                    <p class="text-[10px] text-gray-400">Shopee e-wallet</p>
                                </div>
                            </button>
                            <!-- LinkAja -->
                            <button @click="selectMethod('LinkAja')" class="flex items-center gap-3 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-red-500 hover:bg-red-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-rose-600 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <span class="text-white font-black text-[10px]">LA</span>
                                </div>
                                <div>
                                    <p class="font-black text-gray-800 text-sm group-hover:text-rose-700">LinkAja</p>
                                    <p class="text-[10px] text-gray-400">Telkomsel wallet</p>
                                </div>
                            </button>
                        </div>

                        <!-- Bank Transfer Section -->
                        <p class="text-xs font-black text-gray-400 uppercase tracking-widest mb-3">Transfer Bank</p>
                        <div class="space-y-2">
                            <!-- BCA -->
                            <button @click="selectMethod('Transfer BCA')" class="w-full flex items-center gap-4 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-blue-500 hover:bg-blue-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-blue-700 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <span class="text-white font-black text-xs">BCA</span>
                                </div>
                                <div class="flex-1">
                                    <p class="font-black text-gray-800 text-sm group-hover:text-blue-700">Bank BCA</p>
                                    <p class="text-[10px] text-gray-400">Transfer ATM / KlikBCA / myBCA</p>
                                </div>
                                <svg class="w-4 h-4 text-gray-300 group-hover:text-blue-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                            <!-- Mandiri -->
                            <button @click="selectMethod('Transfer Mandiri')" class="w-full flex items-center gap-4 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-amber-500 hover:bg-amber-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <span class="text-white font-black text-[10px]">MDR</span>
                                </div>
                                <div class="flex-1">
                                    <p class="font-black text-gray-800 text-sm group-hover:text-amber-700">Bank Mandiri</p>
                                    <p class="text-[10px] text-gray-400">Transfer ATM / Livin' by Mandiri</p>
                                </div>
                                <svg class="w-4 h-4 text-gray-300 group-hover:text-amber-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                            <!-- BRI -->
                            <button @click="selectMethod('Transfer BRI')" class="w-full flex items-center gap-4 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-sky-500 hover:bg-sky-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-sky-600 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <span class="text-white font-black text-xs">BRI</span>
                                </div>
                                <div class="flex-1">
                                    <p class="font-black text-gray-800 text-sm group-hover:text-sky-700">Bank BRI</p>
                                    <p class="text-[10px] text-gray-400">Transfer ATM / BRImo</p>
                                </div>
                                <svg class="w-4 h-4 text-gray-300 group-hover:text-sky-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                            <!-- BNI -->
                            <button @click="selectMethod('Transfer BNI')" class="w-full flex items-center gap-4 p-3.5 border-2 border-gray-100 rounded-2xl hover:border-orange-500 hover:bg-orange-50/50 hover:shadow-sm transition-all duration-200 group text-left cursor-pointer">
                                <div class="w-10 h-10 rounded-xl bg-orange-600 flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                                    <span class="text-white font-black text-xs">BNI</span>
                                </div>
                                <div class="flex-1">
                                    <p class="font-black text-gray-800 text-sm group-hover:text-orange-700">Bank BNI</p>
                                    <p class="text-[10px] text-gray-400">Transfer ATM / BNI Mobile Banking</p>
                                </div>
                                <svg class="w-4 h-4 text-gray-300 group-hover:text-orange-500 group-hover:translate-x-1 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </div>

                        <!-- Security badge -->
                        <div class="mt-5 flex items-center justify-center gap-2 text-xs text-gray-400">
                            <svg class="w-3.5 h-3.5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                            <span>Pembayaran aman & terenkripsi oleh sistem InMatch</span>
                        </div>
                    </div>

                    <!-- STEP 2: Payment Detail (Smooth Fade + Slide) -->
                    <div x-show="paymentStep === 2"
                         x-transition:enter="transition ease-out duration-300 transform"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0">

                        <!-- Selected Method Header -->
                        <div class="flex items-center justify-between mb-5">
                            <button type="button" @click="backToStep1()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-bold transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                Ganti Metode
                            </button>
                            <div class="flex items-center gap-2 bg-indigo-50 border border-indigo-200 rounded-xl px-3 py-1.5 shadow-xs">
                                <svg class="w-3.5 h-3.5 text-indigo-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                <span class="text-xs font-black text-indigo-700" x-text="selectedPayment"></span>
                            </div>
                        </div>

                        <!-- QRIS / E-Wallet View -->
                        <template x-if="selectedPayment && !selectedPayment.startsWith('Transfer')">
                            <div>
                                <!-- QR Code Box with Live Countdown -->
                                <div class="flex flex-col items-center mb-5">
                                    <div class="bg-gradient-to-br from-indigo-50 to-purple-50 p-4 rounded-3xl border border-indigo-100 shadow-inner mb-3 relative group">
                                        <div class="bg-white p-3 rounded-2xl shadow-sm border border-gray-100">
                                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=INMATCH-PAY-{{ $endorsement->id }}&color=4f46e5&bgcolor=ffffff" alt="QR Code" class="w-44 h-44 rounded-xl">
                                        </div>
                                    </div>

                                    <!-- Live Expiration Timer -->
                                    <div class="flex items-center gap-2 text-sm text-gray-500 mb-1.5">
                                        <svg class="w-4 h-4 text-orange-500 animate-pulse shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/></svg>
                                        <span>QR kedaluwarsa dalam</span>
                                        <span class="font-mono font-black px-2 py-0.5 rounded-lg text-xs tracking-wider transition-colors"
                                              :class="qrSeconds < 60 ? 'bg-red-100 text-red-600 animate-pulse' : 'bg-orange-100 text-orange-700'"
                                              x-text="formatTime(qrSeconds)">15:00</span>
                                        <template x-if="qrSeconds === 0">
                                            <button type="button" @click="startQrTimer()" class="text-xs text-indigo-600 hover:text-indigo-800 font-bold underline ml-1 cursor-pointer">
                                                Perbarui QR
                                            </button>
                                        </template>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-xs text-gray-400">
                                        <svg class="w-3.5 h-3.5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                                        Scan dengan aplikasi <span class="font-bold text-gray-700" x-text="selectedPayment"></span>
                                    </div>
                                </div>

                                <!-- How to pay steps -->
                                <div class="bg-gray-50/80 rounded-2xl p-4 mb-5 border border-gray-100">
                                    <p class="text-xs font-black text-gray-400 uppercase tracking-widest mb-3">Petunjuk Pembayaran</p>
                                    <div class="space-y-2.5">
                                        <div class="flex items-start gap-3">
                                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">1</span>
                                            <p class="text-xs text-gray-600">Buka aplikasi <span class="font-bold text-gray-800" x-text="selectedPayment"></span> di smartphone Anda</p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
                                            <p class="text-xs text-gray-600">Pilih menu <span class="font-bold text-gray-800">Scan QR</span> dan arahkan kamera ke kode QR di atas</p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">3</span>
                                            <p class="text-xs text-gray-600">Pastikan nominal sesuai <span class="font-bold text-indigo-600">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</span> lalu selesaikan</p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">4</span>
                                            <p class="text-xs text-gray-600">Setelah sukses di aplikasi, klik tombol <span class="font-bold text-emerald-700">Konfirmasi Pembayaran</span> di bawah</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Bank Transfer Detail -->
                        <template x-if="selectedPayment && selectedPayment.startsWith('Transfer')">
                            <div class="mb-5">
                                <!-- BCA detail -->
                                <template x-if="selectedPayment === 'Transfer BCA'">
                                    <div class="bg-blue-50/80 border-2 border-blue-200 rounded-2xl p-4 mb-4">
                                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-blue-200">
                                            <div class="w-10 h-10 rounded-xl bg-blue-700 flex items-center justify-center shadow-sm">
                                                <span class="text-white font-black text-xs">BCA</span>
                                            </div>
                                            <div>
                                                <p class="font-black text-blue-900">Bank Central Asia (BCA)</p>
                                                <p class="text-xs text-blue-600">Rekening Resmi InMatch Escrow</p>
                                            </div>
                                        </div>
                                        <div class="space-y-2.5 text-sm">
                                            <div class="flex items-center justify-between">
                                                <span class="text-gray-500 text-xs font-semibold">No. Rekening</span>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-black text-blue-800 tracking-wider font-mono text-base">8293 1102 33</span>
                                                    <button type="button" @click="copyRekening('8293 1102 33')" class="px-2 py-0.5 rounded-lg text-xs font-bold transition-all" :class="copiedText === '8293 1102 33' ? 'bg-emerald-600 text-white' : 'bg-blue-600 text-white hover:bg-blue-700'">
                                                        <span x-text="copiedText === '8293 1102 33' ? '✓ Tersalin' : 'Salin'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <span class="text-gray-500 text-xs font-semibold">Atas Nama</span>
                                                <span class="font-bold text-gray-800 text-xs">INMATCH DIGITAL KREATIF</span>
                                            </div>
                                            <div class="flex items-center justify-between border-t border-blue-200 pt-2.5 mt-2">
                                                <span class="text-gray-700 font-bold text-xs">Total Transfer</span>
                                                <span class="font-black text-blue-800 text-base">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Mandiri detail -->
                                <template x-if="selectedPayment === 'Transfer Mandiri'">
                                    <div class="bg-amber-50/80 border-2 border-amber-200 rounded-2xl p-4 mb-4">
                                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-amber-200">
                                            <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center shadow-sm">
                                                <span class="text-white font-black text-[10px]">MDR</span>
                                            </div>
                                            <div>
                                                <p class="font-black text-amber-950">Bank Mandiri</p>
                                                <p class="text-xs text-amber-700">Rekening Resmi InMatch Escrow</p>
                                            </div>
                                        </div>
                                        <div class="space-y-2.5 text-sm">
                                            <div class="flex items-center justify-between">
                                                <span class="text-gray-500 text-xs font-semibold">No. Rekening</span>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-black text-amber-900 tracking-wider font-mono text-base">1420 0987 6543</span>
                                                    <button type="button" @click="copyRekening('1420 0987 6543')" class="px-2 py-0.5 rounded-lg text-xs font-bold transition-all" :class="copiedText === '1420 0987 6543' ? 'bg-emerald-600 text-white' : 'bg-amber-600 text-white hover:bg-amber-700'">
                                                        <span x-text="copiedText === '1420 0987 6543' ? '✓ Tersalin' : 'Salin'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <span class="text-gray-500 text-xs font-semibold">Atas Nama</span>
                                                <span class="font-bold text-gray-800 text-xs">INMATCH DIGITAL KREATIF</span>
                                            </div>
                                            <div class="flex items-center justify-between border-t border-amber-200 pt-2.5 mt-2">
                                                <span class="text-gray-700 font-bold text-xs">Total Transfer</span>
                                                <span class="font-black text-amber-900 text-base">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- BRI detail -->
                                <template x-if="selectedPayment === 'Transfer BRI'">
                                    <div class="bg-sky-50/80 border-2 border-sky-200 rounded-2xl p-4 mb-4">
                                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-sky-200">
                                            <div class="w-10 h-10 rounded-xl bg-sky-600 flex items-center justify-center shadow-sm">
                                                <span class="text-white font-black text-xs">BRI</span>
                                            </div>
                                            <div>
                                                <p class="font-black text-sky-950">Bank Rakyat Indonesia (BRI)</p>
                                                <p class="text-xs text-sky-700">Rekening Resmi InMatch Escrow</p>
                                            </div>
                                        </div>
                                        <div class="space-y-2.5 text-sm">
                                            <div class="flex items-center justify-between">
                                                <span class="text-gray-500 text-xs font-semibold">No. Rekening</span>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-black text-sky-900 tracking-wider font-mono text-base">0353 0100 1234 56</span>
                                                    <button type="button" @click="copyRekening('0353 0100 1234 56')" class="px-2 py-0.5 rounded-lg text-xs font-bold transition-all" :class="copiedText === '0353 0100 1234 56' ? 'bg-emerald-600 text-white' : 'bg-sky-600 text-white hover:bg-sky-700'">
                                                        <span x-text="copiedText === '0353 0100 1234 56' ? '✓ Tersalin' : 'Salin'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <span class="text-gray-500 text-xs font-semibold">Atas Nama</span>
                                                <span class="font-bold text-gray-800 text-xs">INMATCH DIGITAL KREATIF</span>
                                            </div>
                                            <div class="flex items-center justify-between border-t border-sky-200 pt-2.5 mt-2">
                                                <span class="text-gray-700 font-bold text-xs">Total Transfer</span>
                                                <span class="font-black text-sky-900 text-base">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- BNI detail -->
                                <template x-if="selectedPayment === 'Transfer BNI'">
                                    <div class="bg-orange-50/80 border-2 border-orange-200 rounded-2xl p-4 mb-4">
                                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-orange-200">
                                            <div class="w-10 h-10 rounded-xl bg-orange-600 flex items-center justify-center shadow-sm">
                                                <span class="text-white font-black text-xs">BNI</span>
                                            </div>
                                            <div>
                                                <p class="font-black text-orange-950">Bank Negara Indonesia (BNI)</p>
                                                <p class="text-xs text-orange-700">Rekening Resmi InMatch Escrow</p>
                                            </div>
                                        </div>
                                        <div class="space-y-2.5 text-sm">
                                            <div class="flex items-center justify-between">
                                                <span class="text-gray-500 text-xs font-semibold">No. Rekening</span>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-black text-orange-900 tracking-wider font-mono text-base">9888 7721 3456</span>
                                                    <button type="button" @click="copyRekening('9888 7721 3456')" class="px-2 py-0.5 rounded-lg text-xs font-bold transition-all" :class="copiedText === '9888 7721 3456' ? 'bg-emerald-600 text-white' : 'bg-orange-600 text-white hover:bg-orange-700'">
                                                        <span x-text="copiedText === '9888 7721 3456' ? '✓ Tersalin' : 'Salin'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <span class="text-gray-500 text-xs font-semibold">Atas Nama</span>
                                                <span class="font-bold text-gray-800 text-xs">INMATCH DIGITAL KREATIF</span>
                                            </div>
                                            <div class="flex items-center justify-between border-t border-orange-200 pt-2.5 mt-2">
                                                <span class="text-gray-700 font-bold text-xs">Total Transfer</span>
                                                <span class="font-black text-orange-900 text-base">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- How to bank transfer -->
                                <div class="bg-gray-50/80 rounded-2xl p-4 border border-gray-100 mb-4">
                                    <p class="text-xs font-black text-gray-400 uppercase tracking-widest mb-3">Petunjuk Transfer</p>
                                    <div class="space-y-2.5">
                                        <div class="flex items-start gap-3">
                                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">1</span>
                                            <p class="text-xs text-gray-600">Buka m-Banking atau kunjungi ATM bank Anda</p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
                                            <p class="text-xs text-gray-600">Salin nomor rekening tujuan di atas dan masukkan pada menu transfer</p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">3</span>
                                            <p class="text-xs text-gray-600">Transfer tepat sebesar <span class="font-bold text-indigo-600">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</span></p>
                                        </div>
                                        <div class="flex items-start gap-3">
                                            <span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">4</span>
                                            <p class="text-xs text-gray-600">Setelah transfer selesai, klik tombol <span class="font-bold text-emerald-700">Konfirmasi Pembayaran</span> di bawah</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Confirm payment form -->
                        <form action="{{ route('collaborations.pay', $endorsement->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="payment_method" :value="selectedPayment">
                            <button type="submit" class="w-full py-4 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-black rounded-2xl transition-all shadow-lg shadow-indigo-500/25 hover:shadow-indigo-500/40 hover:-translate-y-0.5 flex items-center justify-center gap-2 cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Konfirmasi Pembayaran Berhasil
                            </button>
                            <p class="text-center text-xs text-gray-400 mt-3">Dengan mengonfirmasi, dana akan diamankan oleh InMatch hingga proyek selesai.</p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Modal -->
    <template x-if="showReportModal">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click="showReportModal = false">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative" @click.stop>
                <div class="flex items-center justify-between pb-3 border-b mb-4">
                    <h3 class="font-bold text-gray-900 text-lg flex items-center gap-2 text-red-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Laporkan Kendala Proyek
                    </h3>
                    <button type="button" @click="showReportModal = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form action="{{ route('collaborations.report', $endorsement->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Alasan Pengaduan</label>
                        <select name="reason" class="w-full text-sm border-gray-300 rounded-xl focus:border-red-500 focus:ring-red-500" required>
                            <option value="Hasil Kerja Tidak Sesuai Brief">Hasil Kerja Tidak Sesuai Brief</option>
                            <option value="Komunikasi Tidak Responsif / Menghilang">Komunikasi Tidak Responsif / Menghilang</option>
                            <option value="Pelanggaran Etika / Kata-kata Kasar">Pelanggaran Etika / Kata-kata Kasar</option>
                            <option value="Dugaan Penipuan / Plagiarisme">Dugaan Penipuan / Plagiarisme</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Rincian Kronologi Masalah</label>
                        <textarea name="description" rows="4" class="w-full text-sm border-gray-300 rounded-xl focus:border-red-500 focus:ring-red-500" placeholder="Jelaskan secara jelas kendala yang Anda alami..." required></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Bukti Lampiran (Opsional, Maks 5MB)</label>
                        <input type="file" name="proof_file" accept="image/*,.pdf,video/mp4" class="block w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100">
                        <p class="text-[11px] text-gray-400 mt-1">Format: JPG, PNG, PDF, atau MP4.</p>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-3 border-t">
                        <button type="button" @click="showReportModal = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-xl text-xs transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                            Kirim Laporan ke Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- Scroll to bottom script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var chatContainer = document.getElementById('chat-container');
            if(chatContainer) {
                chatContainer.scrollTop = chatContainer.scrollHeight;
            }
        });
    </script>
</x-user-layout>
