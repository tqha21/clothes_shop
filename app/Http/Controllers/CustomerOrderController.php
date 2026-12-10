<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerOrderController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
        $this->middleware('auth');
    }

    /**
     * Danh sách đơn hàng của khách hàng kèm tab trạng thái
     */
    public function index(Request $request)
    {
        $userId = Auth::id();
        $status = $request->query('status', 'all');

        $query = Order::with(['items.product', 'payments'])
            ->where('user_id', $userId)
            ->latest();

        if ($status !== 'all' && in_array($status, ['pending', 'shipping', 'completed', 'cancelled'])) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(10)->withQueryString();

        // Đếm số lượng theo trạng thái để hiển thị badge ở các tab
        $counts = [
            'all' => Order::where('user_id', $userId)->count(),
            'pending' => Order::where('user_id', $userId)->where('status', 'pending')->count(),
            'shipping' => Order::where('user_id', $userId)->where('status', 'shipping')->count(),
            'completed' => Order::where('user_id', $userId)->where('status', 'completed')->count(),
            'cancelled' => Order::where('user_id', $userId)->where('status', 'cancelled')->count(),
        ];

        return view('customer.orders.index', compact('orders', 'status', 'counts'));
    }

    /**
     * Xem chi tiết đơn hàng & theo dõi lộ trình vận chuyển Shopee Tracking
     */
    public function show(Order $order)
    {
        if ($order->user_id !== Auth::id() && !Auth::user()->isEmployee()) {
            abort(403, 'Bạn không có quyền xem đơn hàng này.');
        }

        $order->load(['items.product', 'payments']);

        return view('customer.orders.show', compact('order'));
    }

    /**
     * In hóa đơn bán hàng chuyên nghiệp (Printable Invoice)
     */
    public function printInvoice(Order $order)
    {
        if ($order->user_id !== Auth::id() && !Auth::user()->isEmployee()) {
            abort(403, 'Bạn không có quyền in hóa đơn này.');
        }

        $order->load(['items.product', 'user']);

        return view('orders.invoice', compact('order'));
    }

    /**
     * Khách hàng tự hủy đơn hàng (chỉ cho phép khi đơn đang ở trạng thái pending)
     */
    public function cancel(Request $request, Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Bạn không có quyền hủy đơn hàng này.');
        }

        if ($order->status !== 'pending') {
            return back()->with('error', 'Chỉ có thể hủy đơn hàng khi đơn đang ở trạng thái "Chờ đóng gói".');
        }

        $rules = [
            'cancel_reason' => 'nullable|string|max:255',
        ];

        $isPaid = ($order->payment_status === 'paid');
        if ($isPaid) {
            $rules['refund_bank_name'] = 'required|string|max:100';
            $rules['refund_account_number'] = 'required|string|max:50';
            $rules['refund_account_name'] = 'required|string|max:100';
        }

        $validated = $request->validate($rules, [
            'refund_bank_name.required' => 'Vui lòng nhập tên ngân hàng nhận hoàn tiền.',
            'refund_account_number.required' => 'Vui lòng nhập số tài khoản nhận hoàn tiền.',
            'refund_account_name.required' => 'Vui lòng nhập tên chủ tài khoản nhận hoàn tiền.',
        ]);

        $reason = trim((string) ($validated['cancel_reason'] ?? ''));
        if ($reason === '') {
            $reason = 'Khách hàng tự hủy đơn';
        }

        $refundInfo = [];
        if ($isPaid) {
            $refundInfo = [
                'bank_name' => trim((string) $validated['refund_bank_name']),
                'account_number' => trim((string) $validated['refund_account_number']),
                'account_name' => strtoupper(trim((string) $validated['refund_account_name'])),
            ];
        }

        try {
            $updated = $this->orderService->cancel($order, Auth::user(), 'Khách hàng hủy: ' . $reason, $refundInfo);
            $orderCode = '#HTD-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);

            if ($updated->payment_status === 'refund_pending') {
                return back()->with('success', "Đã hủy đơn hàng {$orderCode} thành công, hoàn lại tồn kho và ghi nhận yêu cầu hoàn tiền " . number_format($order->total) . "đ về {$refundInfo['bank_name']} - STK {$refundInfo['account_number']}.");
            }

            return back()->with('success', "Đã hủy đơn hàng {$orderCode} thành công và hoàn lại tồn kho.");
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Không thể hủy đơn hàng lúc này. Vui lòng thử lại.');
        }
    }
}

