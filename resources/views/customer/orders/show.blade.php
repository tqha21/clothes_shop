@extends('layouts.storefront')

@section('title', 'Theo Dõi Đơn Hàng #HTD-' . str_pad($order->id, 6, '0', STR_PAD_LEFT))

@section('content')
<div class="bg-slate-50 min-h-screen py-8">
    <div class="max-w-5xl mx-auto px-4">

        <!-- Breadcrumb & Top Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <nav class="text-xs text-slate-500 flex items-center gap-2">
                <a href="{{ route('home') }}" class="hover:text-red-600 transition">Trang chủ</a>
                <span>/</span>
                <a href="{{ route('customer.orders.index') }}" class="hover:text-red-600 transition">Đơn hàng của tôi</a>
                <span>/</span>
                <span class="text-slate-900 font-semibold">#HTD-{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</span>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('customer.orders.index') }}" class="px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 transition flex items-center gap-1">
                    ← Danh sách đơn hàng
                </a>
                @if($order->status === 'pending' && $order->user_id === auth()->id())
                <button type="button" onclick="document.getElementById('cancelShowOrderModal').classList.remove('hidden'); document.getElementById('cancelShowOrderModal').classList.add('flex');" class="px-3.5 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-xl text-xs font-bold transition flex items-center gap-1">
                    ✕ Hủy Đơn Hàng
                </button>
                @endif
                <a href="{{ route('orders.invoice.print', ['order' => $order->id, 'autoprint' => 1]) }}" target="_blank" class="px-4 py-1.5 bg-gradient-to-r from-red-600 to-indigo-600 text-white rounded-xl text-xs font-bold shadow-xs hover:opacity-95 transition flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    In Hóa Đơn
                </a>
            </div>
        </div>

        @if(session('success'))
        <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-medium flex items-center gap-2.5">
            <span class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center text-xs font-bold flex-shrink-0">✓</span>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm font-medium flex items-center gap-2.5">
            <span class="w-6 h-6 rounded-full bg-red-500 text-white flex items-center justify-center text-xs font-bold flex-shrink-0">!</span>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        @if($order->status === 'cancelled')
        @php
            $refundTx = $order->payments->where('type', 'refund')->sortByDesc('id')->first();
        @endphp
        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-red-600 text-white flex items-center justify-center font-bold flex-shrink-0">✕</div>
            <div class="space-y-1">
                <h3 class="text-sm font-bold text-red-900">Đơn hàng đã bị hủy</h3>
                <p class="text-xs text-red-700">Đơn hàng #HTD-{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }} đã được hủy{{ $order->cancelled_at ? ' vào lúc ' . $order->cancelled_at->format('H:i d/m/Y') : '' }}. Tồn kho đã được hoàn lại hệ thống.</p>
                @if($order->payment_status === 'refund_pending')
                    <p class="text-xs font-bold text-amber-800 bg-amber-100/80 border border-amber-200 rounded-lg px-2.5 py-1.5 inline-block">
                        ⏳ Đang chờ Admin hoàn tiền {{ number_format($refundTx->amount ?? $order->total) }}đ{{ $refundTx && $refundTx->note ? ' — ' . $refundTx->note : '' }}
                    </p>
                @elseif($order->payment_status === 'refunded')
                    <p class="text-xs font-bold text-emerald-800 bg-emerald-100/80 border border-emerald-200 rounded-lg px-2.5 py-1.5 inline-block">
                        ✓ Đã hoàn tiền {{ number_format($order->refunded_amount ?: $order->total) }}đ thành công{{ $refundTx && $refundTx->reference ? ' (Mã GD: ' . $refundTx->reference . ')' : '' }}
                    </p>
                @endif
            </div>
        </div>
        @endif

        <!-- THÔNG TIN VẬN CHUYỂN & LỘ TRÌNH -->
        @if($order->status === 'cancelled')
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden mb-6">
            <div class="bg-gradient-to-r from-slate-700 via-slate-800 to-slate-900 p-5 sm:p-7 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-red-500/20 flex items-center justify-center text-xl border border-red-400/30 flex-shrink-0 text-red-300 font-bold">
                            ✕
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-base sm:text-xl font-bold text-white tracking-wide">
                                    Đơn Hàng Đã Bị Hủy
                                </h2>
                                <span class="bg-red-500 text-white text-[10px] font-extrabold px-2.5 py-0.5 rounded-full uppercase tracking-wider">
                                    Đã hủy
                                </span>
                            </div>
                            <p class="text-xs text-slate-300 mt-1">
                                Không còn giao hàng — tồn kho sản phẩm đã được hoàn lại hệ thống.
                            </p>
                        </div>
                    </div>
                    <div class="sm:text-right bg-white/10 sm:bg-transparent p-3 sm:p-0 rounded-2xl border border-white/15 sm:border-0">
                        <span class="text-xs text-slate-300 block">Thời gian hủy:</span>
                        <strong class="text-sm sm:text-base font-bold text-white block">
                            {{ $order->cancelled_at ? $order->cancelled_at->format('H:i d/m/Y') : $order->updated_at->format('H:i d/m/Y') }}
                        </strong>
                    </div>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                <h3 class="text-sm font-bold text-slate-900 mb-6 flex items-center gap-2">
                    📋 Lịch Sử Đơn Hàng
                </h3>
                <div class="relative pl-6 space-y-7 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                    <div class="relative">
                        <div class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] font-bold ring-4 ring-white">✓</div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h5 class="text-xs sm:text-sm font-bold text-slate-900">Đơn hàng đã được đặt</h5>
                            <span class="text-xs font-mono text-slate-400">{{ $order->created_at->format('H:i d/m/Y') }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Đơn hàng #HTD-{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }} đã được tạo trên hệ thống.</p>
                    </div>
                    <div class="relative">
                        <div class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-red-600 text-white flex items-center justify-center text-[10px] font-bold ring-4 ring-red-50">✕</div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h5 class="text-xs sm:text-sm font-bold text-red-700 flex items-center gap-2">
                                Đơn hàng đã bị hủy
                                <span class="text-[10px] font-bold text-red-700 bg-red-100 px-2 py-0.5 rounded-full">Đã hủy</span>
                            </h5>
                            <span class="text-xs font-mono text-slate-400">{{ $order->cancelled_at ? $order->cancelled_at->format('H:i d/m/Y') : $order->updated_at->format('H:i d/m/Y') }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Lệnh giao hàng đã dừng. Tồn kho đã được hoàn lại toàn bộ.</p>
                    </div>
                </div>
            </div>
        </div>
        @else
        <!-- THÔNG TIN VẬN CHUYỂN & LỘ TRÌNH CHUẨN SHOPEE EXPRESS -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden mb-6">
            <!-- Header Vận chuyển phong cách Shopee -->
            <div class="bg-gradient-to-r from-orange-500 via-orange-600 to-amber-500 p-5 sm:p-7 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-2xl shadow-inner border border-white/30 flex-shrink-0">
                            🚚
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-base sm:text-xl font-bold text-white tracking-wide">
                                    {{ $order->shipping_carrier ?? 'SPX Express (Shopee Xpress)' }}
                                </h2>
                                <span class="bg-white text-orange-600 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full uppercase tracking-wider">
                                    {{ $order->shipping_method_name }}
                                </span>
                            </div>
                            <p class="text-xs text-orange-100 mt-1 flex items-center gap-2">
                                <span>Mã vận đơn:</span>
                                <strong class="font-mono text-sm tracking-wider text-white bg-black/25 px-2 py-0.5 rounded-lg border border-white/20">
                                    {{ $order->formatted_tracking_code }}
                                </strong>
                                <button type="button" onclick="navigator.clipboard.writeText('{{ $order->formatted_tracking_code }}').then(() => alert('Đã sao chép mã vận đơn!'))" class="text-[11px] underline text-orange-100 hover:text-white transition">
                                    Sao chép
                                </button>
                            </p>
                        </div>
                    </div>

                    <div class="sm:text-right bg-white/10 sm:bg-transparent p-3 sm:p-0 rounded-2xl backdrop-blur-xs sm:backdrop-blur-none border border-white/15 sm:border-0">
                        <span class="text-xs text-orange-100 block">Thời gian giao dự kiến:</span>
                        <strong class="text-sm sm:text-lg font-bold text-white block">
                            {{ $order->estimated_delivery ?? 'Nhận hàng vào 2-3 ngày tới' }}
                        </strong>
                    </div>
                </div>

                <!-- Badge quyền lợi Đồng kiểm -->
                <div class="mt-4 pt-3 border-t border-white/20 flex items-center justify-between text-xs text-orange-100 flex-wrap gap-2">
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded-full bg-emerald-400 text-emerald-950 flex items-center justify-center text-[10px] font-black">✓</span>
                        <span><strong>Được đồng kiểm:</strong> Kiểm tra ngoại quan sản phẩm cùng bưu tá trước khi nhận hàng</span>
                    </div>
                    <span class="bg-black/20 text-white text-[11px] px-2.5 py-1 rounded-lg border border-white/20">
                        Đổi trả 7 ngày miễn phí
                    </span>
                </div>
            </div>

            <!-- Lộ trình vận chuyển chi tiết theo trạm (Shopee Tracking Timeline) -->
            <div class="p-6 sm:p-8">
                <h3 class="text-sm font-bold text-slate-900 mb-6 flex items-center gap-2">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Lộ Trình Vận Chuyển Chi Tiết
                </h3>

                @php
                    $isCompleted = ($order->status === 'completed');
                    $isShipping = in_array($order->status, ['shipping', 'completed']);
                    $isPending = ($order->status === 'pending');
                @endphp

                <div class="relative pl-6 space-y-7 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">

                    <!-- Trạm 1: Đặt hàng thành công -->
                    <div class="relative group">
                        <div class="absolute -left-6 top-1 w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] font-bold shadow-md shadow-emerald-500/30 ring-4 ring-white">
                            ✓
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h5 class="text-xs sm:text-sm font-bold text-slate-900 flex items-center gap-2">
                                Đơn hàng đã được đặt thành công
                                <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Hoàn tất</span>
                            </h5>
                            <span class="text-xs font-mono text-slate-400">{{ $order->created_at->format('H:i d/m/Y') }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Đơn hàng #HTD-{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }} đã được tiếp nhận vào hệ thống kho vận.</p>
                    </div>

                    <!-- Trạm 2: Đang chuẩn bị hàng -->
                    <div class="relative group">
                        <div class="absolute -left-6 top-1 w-5 h-5 rounded-full {{ $isPending ? 'bg-orange-500 text-white animate-pulse ring-4 ring-orange-100' : 'bg-emerald-500 text-white ring-4 ring-white' }} flex items-center justify-center text-[10px] font-bold shadow-xs">
                            {{ $isPending ? '●' : '✓' }}
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h5 class="text-xs sm:text-sm font-bold {{ $isPending ? 'text-orange-600' : 'text-slate-900' }} flex items-center gap-2">
                                Người bán đang chuẩn bị đơn hàng
                                @if($isPending)
                                <span class="text-[10px] font-bold text-orange-700 bg-orange-100 px-2 py-0.5 rounded-full">Hiện tại</span>
                                @else
                                <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Hoàn tất</span>
                                @endif
                            </h5>
                            <span class="text-xs font-mono text-slate-400">{{ $order->created_at->addMinutes(20)->format('H:i d/m/Y') }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Tổng kho HTD Store đang kiểm tra chất lượng, đóng gói tiêu chuẩn và dán mã vận đơn <strong>{{ $order->formatted_tracking_code }}</strong>.</p>
                    </div>

                    <!-- Trạm 3: Đơn vị vận chuyển đã lấy hàng -->
                    <div class="relative group">
                        <div class="absolute -left-6 top-1 w-5 h-5 rounded-full {{ $isShipping ? 'bg-emerald-500 text-white ring-4 ring-white' : 'bg-slate-200 text-slate-400' }} flex items-center justify-center text-[10px] font-bold">
                            {{ $isShipping ? '✓' : '3' }}
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h5 class="text-xs sm:text-sm font-bold {{ $isShipping ? 'text-slate-900' : 'text-slate-500' }}">
                                Đơn vị vận chuyển đã lấy hàng & nhập kho phân loại
                            </h5>
                            <span class="text-xs font-mono text-slate-400">
                                {{ $isShipping ? $order->created_at->addHours(2)->format('H:i d/m/Y') : 'Dự kiến hôm nay' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Bưu tá {{ $order->shipping_carrier }} đã nhận kiện hàng. Hàng đã qua máy quét tại Kho Phân Loại Trung Tâm SPX Hub.</p>
                    </div>

                    <!-- Trạm 4: Đang trung chuyển liên tỉnh -->
                    <div class="relative group">
                        <div class="absolute -left-6 top-1 w-5 h-5 rounded-full {{ $isShipping ? 'bg-orange-500 text-white animate-pulse ring-4 ring-orange-100' : 'bg-slate-200 text-slate-400' }} flex items-center justify-center text-[10px] font-bold">
                            {{ $isShipping && !$isCompleted ? '●' : ($isCompleted ? '✓' : '4') }}
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h5 class="text-xs sm:text-sm font-bold {{ $isShipping ? 'text-slate-900' : 'text-slate-500' }} flex items-center gap-2">
                                Đang trung chuyển đến bưu cục phát khu vực của bạn
                                @if($isShipping && !$isCompleted)
                                <span class="text-[10px] font-bold text-orange-700 bg-orange-100 px-2 py-0.5 rounded-full">Đang giao</span>
                                @endif
                            </h5>
                            <span class="text-xs font-mono text-slate-400">
                                {{ $isShipping ? $order->created_at->addHours(12)->format('H:i d/m/Y') : 'Dự kiến' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Kiện hàng đang được điều phối trên tuyến trung chuyển hỏa tốc đến điểm giao nhận gần nhất.</p>
                    </div>

                    <!-- Trạm 5: Giao hàng thành công -->
                    <div class="relative group">
                        <div class="absolute -left-6 top-1 w-5 h-5 rounded-full {{ $isCompleted ? 'bg-emerald-500 text-white ring-4 ring-white' : 'bg-slate-200 text-slate-400' }} flex items-center justify-center text-[10px] font-bold">
                            {{ $isCompleted ? '✓' : '5' }}
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h5 class="text-xs sm:text-sm font-bold {{ $isCompleted ? 'text-emerald-700' : 'text-slate-500' }}">
                                Giao hàng thành công & Hoàn tất đồng kiểm
                            </h5>
                            <span class="text-xs font-mono text-slate-400">
                                {{ $isCompleted ? $order->updated_at->format('H:i d/m/Y') : ($order->estimated_delivery ?? 'Dự kiến') }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            @if($isCompleted)
                            Người nhận đã đồng kiểm tra kiện hàng và hoàn tất nhận bưu phẩm.
                            @else
                            Bưu tá sẽ liên hệ số điện thoại <strong>{{ $order->customer_phone }}</strong> trước khi giao. Vui lòng giữ liên lạc.
                            @endif
                        </p>
                    </div>

                </div>
            </div>
        </div>
        @endif

        <!-- Chi tiết sản phẩm & Thông tin nhận hàng (2 Cột) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- Cột trái: Sản phẩm (8 cols) -->
            <div class="lg:col-span-8 bg-white rounded-3xl p-6 shadow-sm border border-slate-200">
                <h3 class="text-sm font-bold text-slate-900 pb-3 border-b border-slate-100 flex items-center justify-between">
                    <span>📦 Sản Phẩm Trong Đơn Hàng ({{ $order->items->count() }})</span>
                    <span class="text-xs text-slate-400">Tổng SL: {{ $order->items->sum('quantity') }}</span>
                </h3>

                <div class="divide-y divide-slate-100">
                    @foreach($order->items as $item)
                    <div class="flex items-center gap-4 py-4 first:pt-3 last:pb-0">
                        <div class="w-16 h-16 rounded-xl bg-slate-100 overflow-hidden flex-shrink-0 border border-slate-200">
                            @if($item->product && $item->product->image)
                                <img src="{{ asset('storage/' . $item->product->image) }}" alt="{{ $item->product->name }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-xs text-slate-400">Ảnh</div>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-bold text-slate-900 line-clamp-1">{{ $item->product->name ?? 'Sản phẩm' }}</h4>
                            <div class="flex items-center gap-2 text-xs text-slate-500 mt-1">
                                @if($item->size)<span class="bg-slate-100 px-2 py-0.5 rounded text-[11px] font-medium">Size: {{ $item->size }}</span>@endif
                                @if($item->color)<span class="bg-slate-100 px-2 py-0.5 rounded text-[11px] font-medium">Màu: {{ $item->color }}</span>@endif
                                <span>SL: x{{ $item->quantity }}</span>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-sm font-bold text-slate-900">{{ number_format($item->price * $item->quantity) }}đ</span>
                            <span class="text-[11px] text-slate-400 block">{{ number_format($item->price) }}đ / món</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Cột phải: Thông tin giao nhận & Tổng tiền (4 cols) -->
            <div class="lg:col-span-4 bg-white rounded-3xl p-6 shadow-sm border border-slate-200 space-y-4">
                <h3 class="text-sm font-bold text-slate-900 pb-3 border-b border-slate-100">
                    Thông Tin Nhận Hàng
                </h3>

                <div class="space-y-3 text-xs sm:text-[13px] text-slate-700">
                    <div>
                        <span class="text-slate-400 text-xs block">Người nhận:</span>
                        <strong class="text-slate-900 font-semibold">{{ $order->customer_name }}</strong>
                    </div>

                    <div>
                        <span class="text-slate-400 text-xs block">Số điện thoại:</span>
                        <strong class="text-slate-900 font-mono">{{ $order->customer_phone }}</strong>
                    </div>

                    <div>
                        <span class="text-slate-400 text-xs block">Địa chỉ nhận hàng:</span>
                        <p class="text-slate-800 leading-relaxed">{{ $order->customer_address }}</p>
                    </div>

                    <div>
                        <span class="text-slate-400 text-xs block">Hình thức vận chuyển:</span>
                        <span class="bg-orange-100 text-orange-700 text-[11px] font-bold px-2 py-0.5 rounded-md uppercase">
                            {{ $order->shipping_carrier ?? 'SPX Express' }}
                        </span>
                        <span class="text-xs text-slate-500 ml-1">({{ $order->shipping_method_name }})</span>
                    </div>

                    <div>
                        <span class="text-slate-400 text-xs block">Phí vận chuyển:</span>
                        <strong class="{{ $order->shipping_fee > 0 ? 'text-slate-900' : 'text-emerald-600' }}">
                            {{ $order->shipping_fee > 0 ? number_format($order->shipping_fee) . 'đ' : 'MIỄN PHÍ' }}
                        </strong>
                    </div>

                    <div>
                        <span class="text-slate-400 text-xs block">Phương thức thanh toán:</span>
                        <strong class="text-slate-900 uppercase">
                            @if($order->payment_method === 'BANK')
                                Chuyển khoản VietQR
                            @elseif($order->payment_method === 'VNPAY')
                                Cổng VNPAY
                            @elseif($order->payment_method === 'EWALLET')
                                Ví MoMo
                            @else
                                Tiền mặt (COD)
                            @endif
                        </strong>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-between items-baseline">
                        <span class="font-bold text-slate-900">Tổng thanh toán:</span>
                        <span class="text-xl font-black text-red-600 font-mono">{{ number_format($order->total) }}đ</span>
                    </div>
                </div>

                <div class="pt-2">
                    <a href="{{ route('orders.invoice.print', ['order' => $order->id, 'autoprint' => 1]) }}" target="_blank" class="w-full py-3 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        In Hóa Đơn Bán Hàng
                    </a>
                </div>
            </div>

        </div>

    </div>
</div>

@if($order->status === 'pending' && $order->user_id === auth()->id())
<div id="cancelShowOrderModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
            <h3 class="text-base font-bold text-slate-900">Xác nhận hủy đơn #HTD-{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</h3>
            <button type="button" onclick="document.getElementById('cancelShowOrderModal').classList.add('hidden'); document.getElementById('cancelShowOrderModal').classList.remove('flex');" class="text-slate-400 hover:text-slate-600 text-lg font-bold">✕</button>
        </div>
        <form method="POST" action="{{ route('customer.orders.cancel', $order->id) }}">
            @csrf
            <p class="text-xs text-slate-500 mb-3">Bạn chắc chắn muốn hủy đơn hàng này? Sản phẩm sẽ được hoàn lại vào kho.</p>
            <input type="text" name="cancel_reason" value="Khách hàng muốn thay đổi đơn hàng" maxlength="255" placeholder="Nhập lý do hủy đơn..." class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-300 focus:outline-none focus:border-red-500 mb-4">
            @if($order->payment_status === 'paid')
            <div class="mb-4 p-3.5 rounded-2xl bg-amber-50 border border-amber-200 space-y-2.5">
                <p class="text-xs font-bold text-amber-900">💰 Thông tin nhận hoàn tiền ({{ number_format($order->total) }}đ)</p>
                <p class="text-[11px] text-amber-700">Đơn hàng này đã thanh toán. Vui lòng nhập tài khoản ngân hàng để shop hoàn tiền lại cho bạn:</p>
                <input type="text" name="refund_bank_name" required maxlength="100" placeholder="Tên ngân hàng (VD: Techcombank, Vietcombank, MB...)" class="w-full px-3 py-2 text-xs rounded-xl border border-amber-300 bg-white focus:outline-none focus:border-red-500">
                <input type="text" name="refund_account_number" required maxlength="50" placeholder="Số tài khoản nhận tiền" class="w-full px-3 py-2 text-xs rounded-xl border border-amber-300 bg-white focus:outline-none focus:border-red-500">
                <input type="text" name="refund_account_name" required maxlength="100" placeholder="Tên chủ tài khoản (viết hoa không dấu)" class="w-full px-3 py-2 text-xs rounded-xl border border-amber-300 bg-white focus:outline-none focus:border-red-500 uppercase">
            </div>
            @endif
            <div class="flex items-center justify-end gap-2">
                <button type="button" onclick="document.getElementById('cancelShowOrderModal').classList.add('hidden'); document.getElementById('cancelShowOrderModal').classList.remove('flex');" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">Đóng</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm transition">Xác Nhận Hủy Đơn</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

