<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    /**
     * Nhận Webhook biến động số dư tự động từ SePay (Techcombank VietQR).
     */
    public function sepayWebhook(Request $request): JsonResponse
    {
        $configuredToken = (string) config('sepay.webhook_token', '');
        if ($configuredToken !== '') {
            $authHeader = (string) $request->header('Authorization', '');
            $incomingToken = '';
            if (preg_match('/^(?:Apikey|Bearer)\s+(.+)$/i', trim($authHeader), $matches)) {
                $incomingToken = trim($matches[1]);
            }

            if ($incomingToken === '' || !hash_equals($configuredToken, $incomingToken)) {
                Log::warning('SePay webhook unauthorized request', [
                    'ip' => $request->ip(),
                ]);
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
        } elseif (!app()->environment('local')) {
            Log::error('SePay webhook rejected: SEPAY_WEBHOOK_TOKEN is not configured in production.');
            return response()->json(['success' => false, 'message' => 'Webhook token not configured'], 500);
        }

        $payload = $request->all();
        Log::info('SePay webhook received', $payload);

        // Chỉ xử lý giao dịch tiền vào
        if (($payload['transferType'] ?? '') !== 'in') {
            return response()->json(['success' => true, 'message' => 'Ignored non-incoming transaction']);
        }

        // Kiểm tra đúng số tài khoản nhận tiền nếu payload có gửi accountNumber
        $expectedAccount = preg_replace('/\s+/', '', (string) config('sepay.account_number', ''));
        $incomingAccount = preg_replace('/\s+/', '', (string) ($payload['accountNumber'] ?? ''));
        if ($expectedAccount !== '' && $incomingAccount !== '' && $incomingAccount !== $expectedAccount) {
            return response()->json(['success' => true, 'message' => 'Ignored unmatched account number']);
        }

        $amount = (float) ($payload['transferAmount'] ?? 0);
        if ($amount <= 0) {
            return response()->json(['success' => false, 'message' => 'Invalid transfer amount'], 400);
        }

        // Bóc tách mã đơn hàng dạng HTD{id} từ code hoặc content
        $prefix = preg_quote((string) config('sepay.order_prefix', 'HTD'), '/');
        $searchText = trim((string) (($payload['code'] ?? '') . ' ' . ($payload['content'] ?? '') . ' ' . ($payload['description'] ?? '')));
        if (!preg_match('/' . $prefix . '[\s\-_]*(\d+)/i', $searchText, $matches)) {
            return response()->json(['success' => true, 'message' => 'Order code not found in transfer content']);
        }

        $orderId = (int) $matches[1];
        $order = Order::find($orderId);

        if (!$order) {
            return response()->json(['success' => true, 'message' => "Order #{$orderId} not found"]);
        }

        // Idempotent: nếu đã thanh toán rồi thì bỏ qua
        if ($order->payment_status === 'paid') {
            return response()->json(['success' => true, 'message' => 'Order already paid', 'order_id' => $order->id]);
        }

        // Kiểm tra số tiền chuyển khoản có đủ thanh toán đơn hàng không
        if ($amount < (float) $order->total) {
            Log::warning('SePay transfer amount is less than order total', [
                'order_id' => $order->id,
                'expected' => $order->total,
                'received' => $amount,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Insufficient transfer amount',
                'order_id' => $order->id,
            ], 200);
        }

        $reference = (string) ($payload['referenceCode'] ?? $payload['id'] ?? ('SEPAY-' . time()));

        DB::transaction(function () use ($order, $amount, $reference) {
            $order->update([
                'payment_status' => 'paid',
            ]);

            $payment = Payment::where('order_id', $order->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first();

            if ($payment) {
                $payment->update([
                    'status' => 'success',
                    'amount' => $amount,
                    'paid_at' => now(),
                    'reference' => $reference,
                    'note' => 'Thanh toán VietQR Techcombank tự động qua SePay (Ref: ' . $reference . ')',
                ]);
            } else {
                Payment::create([
                    'order_id' => $order->id,
                    'type' => 'payment',
                    'method' => 'bank',
                    'amount' => $amount,
                    'status' => 'success',
                    'paid_at' => now(),
                    'reference' => $reference,
                    'note' => 'Thanh toán VietQR Techcombank tự động qua SePay (Ref: ' . $reference . ')',
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Payment confirmed',
            'order_id' => $order->id,
        ], 200);
    }

    /**
     * API cho trang checkout/success polling kiểm tra trạng thái thanh toán realtime.
     */
    public function checkStatus(Order $order): JsonResponse
    {
        $user = Auth::user();
        if (!$user || ($order->user_id !== $user->id && !$user->isEmployee())) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'order_id' => $order->id,
            'paid' => $order->payment_status === 'paid',
            'payment_status' => $order->payment_status,
            'status' => $order->status,
        ]);
    }

    /**
     * Khách hàng bấm "Tôi Đã Chuyển Khoản Xong" để báo Admin kiểm tra tiền về.
     */
    public function markTransferred(Order $order): JsonResponse
    {
        $user = Auth::user();
        if (!$user || $order->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Không có quyền thao tác đơn hàng này.'], 403);
        }

        if ($order->status === 'cancelled') {
            return response()->json(['success' => false, 'message' => 'Đơn hàng đã bị hủy.'], 400);
        }

        if ($order->payment_status === 'paid') {
            return response()->json(['success' => true, 'paid' => true, 'message' => 'Đơn hàng đã được xác nhận thanh toán trước đó.']);
        }

        $order->update([
            'payment_status' => 'pending_verify',
        ]);

        try {
            ActivityLog::create([
                'description' => 'Khách hàng báo đã chuyển khoản thành công, chờ Admin xác nhận tiền về.',
                'causer_id' => $user->id,
                'subject_type' => Order::class,
                'subject_id' => $order->id,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'success' => true,
            'paid' => false,
            'payment_status' => 'pending_verify',
            'message' => 'Đã ghi nhận thông báo chuyển khoản! Admin sẽ kiểm tra tiền về và xác nhận đơn cho bạn.',
        ]);
    }
}
