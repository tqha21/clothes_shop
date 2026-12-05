@extends('layouts.storefront')

@section('title', 'Chính sách bảo mật - HTD Store')

@section('content')
<div class="bg-gray-50 py-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

        <nav class="mb-8 text-sm text-gray-500">
            <a href="{{ route('home') }}" class="hover:text-red-600">
                Trang chủ
            </a>
            / Chính sách bảo mật
        </nav>

        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 md:p-12">

            <h1 class="text-3xl font-black text-gray-900 mb-8">
                Chính sách bảo mật
            </h1>

            <div class="text-gray-600 leading-relaxed space-y-6">

                <p>
                    HTD Store cung cấp website giới thiệu và mua sắm
                    các sản phẩm thời trang. Chính sách này giải thích
                    cách chúng tôi xử lý thông tin cá nhân của người dùng.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    1. Thông tin được thu thập
                </h2>

                <p>
                    Khi sử dụng website, người dùng có thể cung cấp
                    họ tên, email, số điện thoại, địa chỉ giao hàng
                    và thông tin liên quan đến đơn hàng.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    2. Đăng nhập bằng Google
                </h2>

                <p>
                    Khi người dùng lựa chọn đăng nhập bằng Google,
                    website có thể nhận thông tin tên, địa chỉ email,
                    ảnh đại diện và mã định danh tài khoản Google
                    để xác thực danh tính và quản lý tài khoản.
                </p>

                <p>
                    Website không yêu cầu người dùng cung cấp mật khẩu
                    tài khoản Google trực tiếp cho HTD Store.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    3. Mục đích sử dụng thông tin
                </h2>

                <ul class="list-disc pl-6 space-y-2">
                    <li>Xác thực và quản lý tài khoản khách hàng.</li>
                    <li>Xử lý đơn hàng và hỗ trợ khách hàng.</li>
                    <li>Duy trì hoạt động và bảo mật website.</li>
                    <li>Cải thiện trải nghiệm sử dụng dịch vụ.</li>
                </ul>

                <h2 class="text-xl font-bold text-gray-900">
                    4. Cookie và phiên đăng nhập
                </h2>

                <p>
                    Website sử dụng cookie và phiên đăng nhập để
                    duy trì trạng thái đăng nhập, giỏ hàng và các
                    chức năng cần thiết của hệ thống.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    5. Chatbot AI
                </h2>

                <p>
                    Khi sử dụng chatbot, nội dung câu hỏi có thể
                    được gửi đến nhà cung cấp dịch vụ AI để tạo
                    phản hồi. Người dùng không nên nhập mật khẩu,
                    thông tin thanh toán hoặc dữ liệu nhạy cảm
                    vào chatbot.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    6. Lưu trữ và bảo vệ dữ liệu
                </h2>

                <p>
                    Thông tin tài khoản và đơn hàng được lưu trữ
                    để phục vụ hoạt động của website. Dữ liệu có
                    thể được lưu giữ khi cần thiết để xử lý đơn hàng,
                    hỗ trợ khách hàng và thực hiện nghĩa vụ pháp lý.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    7. Quyền của người dùng
                </h2>

                <p>
                    Người dùng có thể liên hệ với HTD Store để yêu cầu
                    kiểm tra, cập nhật hoặc xóa thông tin cá nhân.
                    Người dùng cũng có thể thu hồi quyền truy cập
                    của ứng dụng trong phần quản lý tài khoản Google.
                </p>

                <h2 class="text-xl font-bold text-gray-900">
                    8. Liên hệ
                </h2>

                <p>
                    Nếu có câu hỏi hoặc yêu cầu liên quan đến
                    dữ liệu cá nhân, vui lòng truy cập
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