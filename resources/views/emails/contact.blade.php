<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên hệ từ khách hàng</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    
    <div style="background: linear-gradient(135deg, #0ea5e9, #06b6d4); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
        <h1>📧 Liên hệ từ khách hàng</h1>
        <p>TourBook - Hệ thống quản lý tour du lịch</p>
    </div>

    <div style="background: #f8fafc; padding: 30px; border-radius: 0 0 10px 10px;">
        
        <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h2>👤 Thông tin khách hàng</h2>
            <p><strong>Họ tên:</strong> {{ $name ?? 'N/A' }}</p>
            <p><strong>Email:</strong> {{ $email ?? 'N/A' }}</p>
            <p><strong>Số điện thoại:</strong> {{ $phone ?? 'N/A' }}</p>
            <p><strong>Chủ đề:</strong> {{ $subject ?? 'N/A' }}</p>
            <p><strong>Thời gian:</strong> {{ $created_at ?? 'N/A' }}</p>
        </div>

        <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #0ea5e9;">
            <h2>💬 Nội dung tin nhắn</h2>
            <div style="background: #f9fafb; padding: 15px; border-radius: 6px; margin-top: 10px; white-space: pre-wrap;">
{{ $message ?? 'N/A' }}
            </div>
        </div>

        @if(str_contains(strtolower($subject ?? ''), 'urgent') || str_contains(strtolower($message ?? ''), 'urgent'))
        <div style="background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 10px; border-radius: 6px; margin: 10px 0;">
            ⚠️ <strong>Tin nhắn khẩn cấp!</strong> Vui lòng phản hồi sớm nhất có thể.
        </div>
        @endif

        <div style="text-align: center; margin-top: 30px; padding: 20px; background: #f9fafb; border-radius: 8px;">
            <h3>📞 Hướng dẫn phản hồi</h3>
            <p>Để phản hồi khách hàng, bạn có thể:</p>
            <p><strong>1. Email trực tiếp:</strong> <a href="mailto:{{ $email ?? 'N/A' }}">{{ $email ?? 'N/A' }}</a></p>
            <p><strong>2. Gọi điện:</strong> {{ $phone ?? 'N/A' }}</p>
            <p><strong>3. Qua hệ thống:</strong> Vào trang admin để quản lý liên hệ</p>
            
            <hr style="margin: 20px 0;">
            <p style="font-size: 12px; color: #6b7280;">
                Email này được gửi tự động từ hệ thống TourBook<br>
                Thời gian: {{ $created_at ?? 'N/A' }}
            </p>
        </div>
    </div>
</body>
</html>
