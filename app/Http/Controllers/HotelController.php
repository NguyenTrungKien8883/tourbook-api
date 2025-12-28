<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HotelController extends Controller
{
    // =========================================================================
    // PHẦN 1: GIỮ NGUYÊN LOGIC CŨ CỦA ÔNG (TÌM KIẾM, LỌC, PHÂN TRANG)
    // =========================================================================
    public function index(Request $request)
    {
        $query = Hotel::active();

        // Filter by location
        if ($request->has('location') && $request->location) {
            $query->byLocation($request->location);
        }

        // Filter by rating
        if ($request->has('rating') && $request->rating) {
            $query->byRating($request->rating);
        }

        // Filter by price range
        if ($request->has('min_price') && $request->min_price) {
            $query->priceRange($request->min_price, $request->max_price ?? 999999999);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $hotels = $query->orderBy('name')
                        ->paginate($request->get('per_page', 12));

        return response()->json([
            'success' => true,
            'data' => $hotels
        ]);
    }

    // =========================================================================
    // PHẦN 2: CẬP NHẬT HÀM SHOW (LẤY THÊM PHÒNG - ROOMS)
    // =========================================================================
    public function show($id)
    {
        // Code cũ: $hotel = Hotel::with('tours')->findOrFail($id);
        
        // Code MỚI: Lấy thêm 'rooms' để hiển thị danh sách phòng cho chức năng đặt phòng riêng
        // Sử dụng find($id) thay vì findOrFail để tự xử lý lỗi 404 mềm mại hơn
        $hotel = Hotel::with(['tours', 'rooms'])->find($id);

        if (!$hotel) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy khách sạn',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $hotel
        ]);
    }

//Admin
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'rating' => 'required|integer|min:1|max:5',
            'price_per_night' => 'required|numeric|min:0',
            'image' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'location' => 'required|string|max:255',
            'address' => 'nullable|string',
            'amenities' => 'nullable|array',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email|max:191',
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        $hotel = Hotel::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Tạo khách sạn thành công',
            'data' => $hotel
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $hotel = Hotel::find($id);

        if (!$hotel) {
             return response()->json(['success' => false, 'message' => 'Không tìm thấy'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'rating' => 'required|integer|min:1|max:5',
            'price_per_night' => 'required|numeric|min:0',
            'image' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'location' => 'required|string|max:255',
            'address' => 'nullable|string',
            'amenities' => 'nullable|array',
            'contact_phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email|max:191',
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        $hotel->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật khách sạn thành công',
            'data' => $hotel
        ]);
    }

    public function destroy($id)
    {
        $hotel = Hotel::find($id);
        
        if (!$hotel) {
             return response()->json(['success' => false, 'message' => 'Không tìm thấy'], 404);
        }

        $hotel->delete();

        return response()->json([
            'success' => true,
            'message' => 'Xóa khách sạn thành công'
        ]);
    }
}