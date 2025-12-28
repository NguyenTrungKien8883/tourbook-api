<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\Category;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class TourController extends Controller
{
    public function index(Request $request)
    {
        try {
            // Ghi log để biết code đã chạy đến đây
            Log::info('API: Bắt đầu lấy danh sách Tour');

            // 1. Khởi tạo query
            // Lưu ý: Tạm thời bỏ 'with' các bảng khác để test xem lỗi có phải do quan hệ không
            $query = Tour::query();
            
            // Nếu muốn lấy quan hệ, mở comment dòng dưới:
            $query = Tour::with(['vehicle', 'category', 'hotels', 'creator']);

            // 2. Xử lý lọc (Filter)
            if ($request->has('category_id') && $request->category_id) {
                $query->where('category_id', $request->category_id);
            }

            if ($request->has('destination') && $request->destination) {
                $query->where('destination', 'like', "%{$request->destination}%");
            }

            if ($request->has('featured') && $request->featured) {
                $query->where('featured', true);
            }

            if ($request->has('available') && $request->available) {
                $query->where('available_slots', '>', 0);
            }

            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('destination', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // 3. Sắp xếp
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            
            switch ($sortBy) {
                case 'price':
                    $query->orderBy('base_price', $sortOrder);
                    break;
                case 'duration':
                    $query->orderBy('duration', $sortOrder);
                    break;
                case 'departure_date':
                    $query->orderBy('departure_date', $sortOrder);
                    break;
                default:
                    $query->orderBy('created_at', $sortOrder);
            }

            // 4. Lấy dữ liệu (Phân trang)
            $tours = $query->paginate($request->get('per_page', 12));

            Log::info('API: Lấy tour thành công', ['count' => $tours->count()]);

            // 5. Trả về kết quả (QUAN TRỌNG NHẤT)
            return response()->json([
                'success' => true,
                'data' => $tours
            ], 200);

        } catch (\Exception $e) {
            // Nếu có lỗi, ghi log và trả về JSON lỗi
            Log::error('API Error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Lỗi Server: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $tour = Tour::with(['vehicle', 'category', 'hotels', 'creator', 'reviews.user'])
                        ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $tour
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy tour hoặc lỗi server',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'destination' => 'required|string|max:255',
                'duration' => 'required|integer|min:1',
                'base_price' => 'required|numeric|min:0',
                'max_participants' => 'required|integer|min:1',
                'available_slots' => 'required|integer|min:0',
                'images' => 'nullable|array',
                'highlights' => 'nullable|array',
                'itinerary' => 'nullable|array',
                'departure_date' => 'required|date',
                'return_date' => 'required|date|after:departure_date',
                'vehicle_id' => 'required|exists:vehicles,id',
                'category_id' => 'required|exists:categories,id',
                'hotel_ids' => 'nullable|array',
                'hotel_ids.*' => 'exists:hotels,id',
                'featured' => 'boolean',
                'created_by' => 'nullable|exists:users,id',
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }
    
            $data = $request->all();
            $data['featured'] = $request->featured ?? false;
            $data['status'] = 'active';
            $data['created_by'] = $request->created_by ?? 1;
    
            $tour = Tour::create($data);
    
            if ($request->has('hotel_ids')) {
                $hotelData = [];
                foreach ($request->hotel_ids as $index => $hotelId) {
                    $hotelData[$hotelId] = ['is_default' => $index === 0];
                }
                $tour->hotels()->attach($hotelData);
            }
    
            $tour->load(['vehicle', 'category', 'hotels', 'creator']);
    
            return response()->json([
                'success' => true,
                'message' => 'Tạo tour thành công',
                'data' => $tour
            ], 201);
        } catch (\Exception $e) {
            Log::error('Create Tour Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Lỗi Server: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $tour = Tour::findOrFail($id);
    
            $validator = Validator::make($request->all(), [
                'title' => 'string|max:255',
                // Add other validation rules as needed
            ]);
    
            if ($validator->fails()) {
                return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
            }
    
            $tour->update($request->all());
    
            if ($request->has('hotel_ids')) {
                $tour->hotels()->detach();
                if (is_array($request->hotel_ids)) {
                    $hotelData = [];
                    foreach ($request->hotel_ids as $index => $hotelId) {
                        $hotelData[$hotelId] = ['is_default' => $index === 0];
                    }
                    $tour->hotels()->attach($hotelData);
                }
            }
    
            $tour->load(['vehicle', 'category', 'hotels']);
    
            return response()->json([
                'success' => true,
                'message' => 'Cập nhật tour thành công',
                'data' => $tour
            ], 200);
    
        } catch (\Exception $e) {
            Log::error('Update Tour Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Lỗi Server: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $tour = Tour::findOrFail($id);
            $tour->delete();
    
            return response()->json([
                'success' => true,
                'message' => 'Xóa tour thành công'
            ], 200);
    
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa tour này',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function featured()
    {
        try {
            $tours = Tour::with(['vehicle', 'category', 'hotels'])
                        ->where('featured', true)
                        ->orderBy('created_at', 'desc')
                        ->limit(6)
                        ->get();

            return response()->json([
                'success' => true,
                'data' => $tours
            ]);
        } catch (\Exception $e) {
             return response()->json([
                'success' => false,
                'message' => 'Lỗi lấy tour nổi bật',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}