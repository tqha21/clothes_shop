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

        $query = Order::with(['items.product'])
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

        $order->load(['items.product']);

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

        $validated = $request->validate([
            'cancel_reason' => 'nullable|string|max:255',
        ]);

        $reason = trim((string) ($validated['cancel_reason'] ?? ''));
        if ($reason === '') {
            $reason = 'Khách hàng tự hủy đơn';
        }

        try {
            $this->orderService->cancel($order, Auth::user(), 'Khách hàng hủy: ' . $reason);

            return back()->with('success', 'Đã hủy đơn hàng #HTD-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) . ' thành công và hoàn lại tồn kho.');
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Không thể hủy đơn hàng lúc này. Vui lòng thử lại.');
        }
    }
}

