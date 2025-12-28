<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Tour;
use App\Models\Hotel;
use App\Mail\BookingConfirmationMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB; // Cần thêm cái này để dùng Transaction
use Illuminate\Support\Facades\Log; // Cần thêm cái này để ghi log lỗi
use Illuminate\Support\Str;
use Exception;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::with(['user', 'tour', 'selectedHotel', 'customers']);

        // Filter by user (for user's own bookings)
        if ($request->has('user_id')) {
            $query->byUser($request->user_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->status);
        }

        // Filter by payment status
        if ($request->has('payment_status')) {
            $query->byPaymentStatus($request->payment_status);
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->where('booking_date', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->where('booking_date', '<=', $request->date_to);
        }

        $bookings = $query->orderBy('booking_date', 'desc')
                          ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $bookings
        ]);
    }

    public function show($id)
    {
        $booking = Booking::with(['user', 'tour.vehicle', 'tour.category', 'selectedHotel', 'customers'])
                          ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $booking
        ]);
    }

    // --- HÀM STORE ĐÃ ĐƯỢC NÂNG CẤP ---
    public function store(Request $request)
    {
        // 1. Validate dữ liệu
        $validator = Validator::make($request->all(), [
            'tour_id' => 'required|exists:tours,id',
            'selected_hotel_id' => 'nullable|exists:hotels,id',
            'participants' => 'required|integer|min:1', // Bỏ max:10 để cho phép đoàn đông hơn nếu cần
            'total_price' => 'nullable|numeric|min:0',
            'booking_date' => 'nullable|date',
            'departure_date' => 'nullable|date',
            'special_requests' => 'nullable|string',
            'notes' => 'nullable|string',
            'user_id' => 'nullable|integer',
            'customers' => 'required|array|min:1',
            'customers.*.full_name' => 'required|string|max:255',
            'customers.*.email' => 'required|email|max:191',
            'customers.*.phone' => 'required|string|max:20',
            // Các validation khác giữ nguyên...
        ]);

        if ($validator->fails()) {
            Log::error('Booking validation failed:', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        // 2. Bắt đầu Transaction (Giao dịch Database)
        DB::beginTransaction();

        try {
            Log::info('Booking request data:', $request->all());

            // 3. KHÓA DÒNG DỮ LIỆU (Pessimistic Locking)
            // lockForUpdate() ngăn người khác sửa Tour này cho đến khi ta xử lý xong
            $tour = Tour::where('id', $request->tour_id)->lockForUpdate()->firstOrFail();

            // 4. Kiểm tra chỗ trống (Lúc này đã an toàn tuyệt đối)
            if ($tour->available_slots < $request->participants) {
                DB::rollBack(); // Hủy giao dịch ngay lập tức
                return response()->json([
                    'success' => false,
                    'message' => 'Rất tiếc, tour này không đủ chỗ trống!'
                ], 400);
            }

            // 5. Tính toán giá
            $totalPrice = $tour->base_price * $request->participants;
            
            if ($request->selected_hotel_id) {
                $hotel = Hotel::find($request->selected_hotel_id);
                if ($hotel) {
                    // Giá khách sạn * số đêm (duration - 1)
                    $nights = max(1, $tour->duration - 1);
                    $hotelPrice = $hotel->price_per_night * $nights;
                    $totalPrice += $hotelPrice;
                }
            }

            // 6. Tạo Booking Code
            $bookingCode = 'TB' . date('Ymd') . strtoupper(Str::random(4));

            // 7. Lưu Booking
            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => $request->user_id ?? 1,
                'tour_id' => $request->tour_id,
                'selected_hotel_id' => $request->selected_hotel_id,
                'participants' => $request->participants,
                'total_price' => $request->total_price ?? $totalPrice,
                'status' => 'pending',
                'payment_status' => 'pending',
                'booking_date' => $request->booking_date ?? now()->toDateString(),
                'departure_date' => $request->departure_date ?? $tour->departure_date,
                'special_requests' => $request->special_requests,
                'notes' => $request->notes,
            ]);

            // 8. Lưu Customers
            foreach ($request->customers as $customerData) {
                $customerData['created_at'] = now();
                $booking->customers()->create($customerData);
            }

            // 9. Trừ số chỗ trống (QUAN TRỌNG)
            $tour->decrement('available_slots', $request->participants);

            // 10. Commit Transaction (Lưu mọi thứ vào DB thành công)
            DB::commit();

            Log::info('Booking created successfully:', ['booking_id' => $booking->id]);

            // 11. Gửi mail (Thực hiện SAU khi commit DB để tránh làm chậm user hoặc lỗi mail gây rollback DB)
            // Reload để lấy đủ quan hệ gửi mail
            $booking->load(['user', 'tour', 'selectedHotel', 'customers']);
            
            try {
                $customerEmail = $request->customers[0]['email'] ?? null;
                if ($customerEmail) {
                    Mail::to($customerEmail)->send(new BookingConfirmationMail($booking));
                    Log::info('Confirmation email sent to:', ['email' => $customerEmail]);
                }
            } catch (Exception $e) {
                Log::error('Failed to send confirmation email:', ['error' => $e->getMessage()]);
                // Không return lỗi ở đây vì đặt tour đã thành công rồi
            }

            return response()->json([
                'success' => true,
                'message' => 'Đặt tour thành công. Email xác nhận đã được gửi!',
                'data' => $booking
            ], 201);

        } catch (Exception $e) {
            DB::rollBack(); // Có lỗi bất kỳ -> Hoàn tác tất cả
            
            Log::error('Booking creation failed:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tạo booking: ' . $e->getMessage()
            ], 500);
        }
    }

    // --- HÀM UPDATE ĐÃ ĐƯỢC NÂNG CẤP LOGIC HOÀN/TRỪ VÉ ---
    public function update(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'status' => 'in:pending,confirmed,cancelled,completed,refunded',
            'payment_status' => 'in:pending,paid,failed,refunded',
            'payment_method' => 'nullable|string|max:50',
            'payment_reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        // 1. Logic khi HỦY đơn -> Hoàn lại vé
        if ($request->status === 'cancelled' && $booking->status !== 'cancelled') {
            $booking->tour->increment('available_slots', $booking->participants);
        }

        // 2. Logic khi KHÔI PHỤC đơn (từ Cancelled -> Confirmed/Pending) -> Trừ lại vé
        if ($booking->status === 'cancelled' && $request->status !== 'cancelled') {
            // Phải kiểm tra xem còn đủ chỗ để khôi phục không
            if ($booking->tour->available_slots >= $booking->participants) {
                $booking->tour->decrement('available_slots', $booking->participants);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể khôi phục đơn hàng vì tour đã hết chỗ!'
                ], 400);
            }
        }

        $booking->update($request->only([
            'status', 'payment_status', 'payment_method', 
            'payment_reference', 'notes'
        ]));

        $booking->load(['user', 'tour', 'selectedHotel', 'customers']);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật đặt tour thành công',
            'data' => $booking
        ]);
    }

    public function destroy($id)
    {
        $booking = Booking::findOrFail($id);
        
        // Chỉ hoàn vé nếu đơn hàng CHƯA bị hủy trước đó
        // (Tránh trường hợp hủy rồi cộng vé, giờ xóa lại cộng thêm lần nữa)
        if ($booking->status !== 'cancelled') {
            $booking->tour->increment('available_slots', $booking->participants);
        }
        
        $booking->delete();

        return response()->json([
            'success' => true,
            'message' => 'Xóa đặt tour thành công'
        ]);
    }

    public function myBookings(Request $request)
    {
        // Vì đã tắt authentication, sử dụng user_id từ request hoặc mặc định là 1
        $userId = $request->get('user_id', 1);
        
        $bookings = Booking::with(['tour', 'selectedHotel', 'customers'])
                          ->byUser($userId)
                          ->orderBy('booking_date', 'desc')
                          ->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $bookings
        ]);
    }

    public function statistics()
    {
        $stats = [
            'total_bookings' => Booking::count(),
            'pending_bookings' => Booking::byStatus('pending')->count(),
            'confirmed_bookings' => Booking::byStatus('confirmed')->count(),
            'cancelled_bookings' => Booking::byStatus('cancelled')->count(),
            'completed_bookings' => Booking::byStatus('completed')->count(),
            'total_revenue' => Booking::byPaymentStatus('paid')->sum('total_price'),
            'recent_bookings' => Booking::recent(7)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}