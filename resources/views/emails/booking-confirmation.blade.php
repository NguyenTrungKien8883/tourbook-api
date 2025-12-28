<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác nhận đặt tour</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #0ea5e9, #06b6d4);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px 10px 0 0;
        }
        .content {
            background: #f8fafc;
            padding: 30px;
            border-radius: 0 0 10px 10px;
        }
        .booking-info {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .label {
            font-weight: bold;
            color: #374151;
        }
        .value {
            color: #6b7280;
        }
        .total-price {
            background: #10b981;
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            margin: 20px 0;
        }
        .customer-list {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .customer-item {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 6px;
            margin: 10px 0;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background: #f9fafb;
            border-radius: 8px;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-pending {
            background: #fef3c7;
            color: #d97706;
        }
        .status-confirmed {
            background: #d1fae5;
            color: #059669;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎉 Xác nhận đặt tour thành công!</h1>
        <p>Mã đặt chỗ: <strong>{{ $booking->booking_code }}</strong></p>
    </div>

    <div class="content">
        <div class="booking-info">
            <h2>📋 Thông tin tour</h2>
            <div class="info-row">
                <span class="label">Tên tour:</span>
                <span class="value">{{ $tour->title }}</span>
            </div>
            <div class="info-row">
                <span class="label">Điểm đến:</span>
                <span class="value">{{ $tour->destination }}</span>
            </div>
            <div class="info-row">
                <span class="label">Thời gian:</span>
                <span class="value">{{ $tour->duration }} ngày {{ $tour->duration - 1 }} đêm</span>
            </div>
            <div class="info-row">
                <span class="label">Khởi hành:</span>
                <span class="value">{{ \Carbon\Carbon::parse($tour->departure_date)->format('d/m/Y') }}</span>
            </div>
            <div class="info-row">
                <span class="label">Trở về:</span>
                <span class="value">{{ \Carbon\Carbon::parse($tour->return_date)->format('d/m/Y') }}</span>
            </div>
            @if($hotel)
            <div class="info-row">
                <span class="label">Khách sạn:</span>
                <span class="value">{{ $hotel->name }}</span>
            </div>
            @endif
            <div class="info-row">
                <span class="label">Số người tham gia:</span>
                <span class="value">{{ $booking->participants }} người</span>
            </div>
            <div class="info-row">
                <span class="label">Trạng thái:</span>
                <span class="value">
                    <span class="status-badge status-{{ $booking->status }}">
                        @if($booking->status == 'pending')
                            Chờ xác nhận
                        @elseif($booking->status == 'confirmed')
                            Đã xác nhận
                        @else
                            {{ ucfirst($booking->status) }}
                        @endif
                    </span>
                </span>
            </div>
        </div>

        @if($customers && count($customers) > 0)
        <div class="customer-list">
            <h2>👥 Thông tin khách hàng</h2>
            @foreach($customers as $customer)
            <div class="customer-item">
                <div class="info-row">
                    <span class="label">Họ tên:</span>
                    <span class="value">{{ $customer->full_name }}</span>
                </div>
                <div class="info-row">
                    <span class="label">Email:</span>
                    <span class="value">{{ $customer->email }}</span>
                </div>
                <div class="info-row">
                    <span class="label">Số điện thoại:</span>
                    <span class="value">{{ $customer->phone }}</span>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <div class="total-price">
            💰 Tổng tiền: {{ number_format($booking->total_price, 0, ',', '.') }} VNĐ
        </div>

        @if($booking->special_requests)
        <div class="booking-info">
            <h2>📝 Yêu cầu đặc biệt</h2>
            <p>{{ $booking->special_requests }}</p>
        </div>
        @endif

        <div class="footer">
            <h3>📞 Liên hệ hỗ trợ</h3>
            <p>Nếu bạn có bất kỳ câu hỏi nào, vui lòng liên hệ với chúng tôi:</p>
            <p><strong>Email:</strong> support@tourbook.com</p>
            <p><strong>Hotline:</strong> 1900 1234</p>
            <p><strong>Website:</strong> <a href="http://localhost:3000">tourbook.com</a></p>
            
            <hr style="margin: 20px 0;">
            <p style="font-size: 12px; color: #6b7280;">
                Cảm ơn bạn đã tin tưởng và lựa chọn TourBook!<br>
                Chúc bạn có một chuyến du lịch tuyệt vời! 🌟
            </p>
        </div>
    </div>
</body>
</html>
