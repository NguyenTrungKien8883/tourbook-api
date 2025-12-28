<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\HotelBooking;

class UserHotelBookingController extends Controller
{
    /**
     * Lấy danh sách đơn đặt phòng của một user cụ thể
     */
    public function myBookings($userId)
    {
        $bookings = HotelBooking::with(['hotel', 'room'])
            ->where('user_id', $userId)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bookings
        ]);
    }

    /**
     * Xem chi tiết 1 đơn hàng (Dành cho user)
     */
    public function show($id)
    {
        $booking = HotelBooking::with(['hotel', 'room'])->find($id);
        
        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn hàng'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $booking
        ]);
    }
}