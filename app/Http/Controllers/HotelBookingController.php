<?php

namespace App\Http\Controllers; // <--- ĐÃ SỬA THÀNH ROOT NAMESPACE

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\HotelBooking;
use App\Models\Room;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

class HotelBookingController extends Controller
{
    // 1. ADMIN: Lấy danh sách đơn
    public function index()
    {
        $bookings = HotelBooking::with(['user', 'hotel', 'room'])
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $bookings
        ]);
    }

    // 2. ADMIN: Cập nhật trạng thái
    public function update(Request $request, $id)
    {
        $booking = HotelBooking::find($id);
        if (!$booking) return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn'], 404);

        $booking->update($request->only(['status', 'payment_status']));

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật thành công',
            'data' => $booking
        ]);
    }

    // 3. USER: Đặt phòng
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required',
            'hotel_id' => 'required',
            'room_id' => 'required',
            'check_in_date' => 'required|date',
            'check_out_date' => 'required|date|after:check_in_date',
            'quantity' => 'required|integer|min:1',
            'guest_name' => 'required',
            'guest_phone' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Dữ liệu không hợp lệ', 'errors' => $validator->errors()], 422);
        }

        $checkIn = Carbon::parse($request->check_in_date);
        $checkOut = Carbon::parse($request->check_out_date);
        $nights = $checkOut->diffInDays($checkIn);
        if ($nights == 0) $nights = 1;

        $room = Room::find($request->room_id);
        if (!$room) return response()->json(['success' => false, 'message' => 'Phòng không tồn tại']);

        $totalPrice = $room->price * $nights * $request->quantity;

        $booking = HotelBooking::create([
            'booking_code' => 'HB' . strtoupper(Str::random(8)),
            'user_id' => $request->user_id,
            'hotel_id' => $request->hotel_id,
            'room_id' => $request->room_id,
            'check_in_date' => $request->check_in_date,
            'check_out_date' => $request->check_out_date,
            'total_nights' => $nights,
            'quantity' => $request->quantity,
            'total_price' => $totalPrice,
            'guest_name' => $request->guest_name,
            'guest_phone' => $request->guest_phone,
            'guest_email' => $request->guest_email,
            'special_requests' => $request->special_requests,
            'payment_method' => $request->payment_method ?? 'COD',
            'status' => 'pending'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đặt phòng thành công!',
            'data' => $booking
        ]);
    }
}