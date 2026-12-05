@extends('layouts.storefront')

@section('title', 'Điều khoản sử dụng - HTD Store')

@section('content')
<div class="bg-gray-50 py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

        <nav class="mb-8 text-sm text-gray-500">
            <a href="{{ route('home') }}" class="hover:text-red-600">
                Trang chủ
            </a>
            / Điều khoản sử dụng
        </nav>

        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 md:p-12">

            <h1 class="text-3xl font-black text-gray-900 mb-8">
                Điều khoản sử dụng
            </h1>

            <div class="text-gray-600 leading-relaxed space-y-6">

                <p>
                    Chào mừng bạn đến với HTD Store.
                    Các điều khoản dưới đây quy định việc sử dụng
                    website và các chức năng được cung cấp.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    1. Tài khoản người dùng
                </h2>

                <p>
                    Người dùng cần cung cấp thông tin chính xác
                    khi đăng ký tài khoản và chịu trách nhiệm
                    bảo mật thông tin đăng nhập của mình.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    2. Đăng nhập bằng Google
                </h2>

                <p>
                    Người dùng có thể sử dụng tài khoản Google
                    của chính mình để xác thực danh tính và
                    truy cập các chức năng dành cho khách hàng.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    3. Sử dụng website
                </h2>

                <ul class="list-disc pl-6 space-y-2">
                    <li>Không truy cập trái phép tài khoản người khác.</li>
                    <li>Không thực hiện hành vi gian lận.</li>
                    <li>Không phá hoại hoặc làm gián đoạn hệ thống.</li>
                    <li>Không sử dụng website cho mục đích trái pháp luật.</li>
                </ul>

                <h2 class="text-xl font-bold text-gray-900">
                    4. Sản phẩm và đơn hàng
                </h2>

                <p>
                    Người dùng cần kiểm tra thông tin sản phẩm,
                    giá bán, số lượng và thông tin giao hàng
                    trước khi xác nhận đơn hàng.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    5. Chatbot AI
                </h2>

                <p>
                    Nội dung do chatbot cung cấp chỉ mang tính
                    hỗ trợ tham khảo và có thể không hoàn toàn
                    chính xác. Người dùng nên kiểm tra thông tin
                    sản phẩm trước khi đưa ra quyết định.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    6. Bảo mật thông tin
                </h2>

                <p>
                    Việc xử lý thông tin cá nhân được mô tả tại
                    <a href="{{ route('privacy.policy') }}"
                       class="text-red-600 font-semibold">
                        Chính sách bảo mật
                    </a>
                    của HTD Store.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    7. Thay đổi điều khoản
                </h2>

                <p>
                    Các điều khoản có thể được cập nhật để phù hợp
                    với hoạt động của website và quy định pháp luật.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    8. Liên hệ
                </h2>

                <p>
                    Nếu có thắc mắc, vui lòng truy cập
                    <a href="{{ route('contact') }}"
                       class="text-red-600 font-semibold">
                        trang liên hệ
                    </a>
                    của HTD Store.
                </p>

            </div>
        </div>
    </div>
</div>
@endsection