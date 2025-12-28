<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['user', 'tour', 'booking'])
                      ->approved();

        // Filter by tour
        if ($request->has('tour_id')) {
            $query->where('tour_id', $request->tour_id);
        }

        // Filter by rating
        if ($request->has('rating')) {
            $query->byRating($request->rating);
        }

        $reviews = $query->orderBy('created_at', 'desc')
                        ->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $reviews
        ]);
    }

    public function show($id)
    {
        $review = Review::with(['user', 'tour', 'booking'])
                        ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $review
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tour_id' => 'required|exists:tours,id',
            'booking_id' => 'required|exists:bookings,id',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:255',
            'comment' => 'required|string',
            'images' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        // Check if user has already reviewed this tour
        $existingReview = Review::where('user_id', auth()->id())
                                ->where('tour_id', $request->tour_id)
                                ->where('booking_id', $request->booking_id)
                                ->first();

        if ($existingReview) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn đã đánh giá tour này rồi'
            ], 400);
        }

        // Check if user has completed booking
        $booking = auth()->user()->bookings()
                                ->where('id', $request->booking_id)
                                ->where('tour_id', $request->tour_id)
                                ->where('status', 'completed')
                                ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn chỉ có thể đánh giá tour đã hoàn thành'
            ], 400);
        }

        $review = Review::create([
            'user_id' => auth()->id(),
            'tour_id' => $request->tour_id,
            'booking_id' => $request->booking_id,
            'rating' => $request->rating,
            'title' => $request->title,
            'comment' => $request->comment,
            'images' => $request->images ?? [],
            'status' => 'pending',
        ]);

        $review->load(['user', 'tour', 'booking']);

        return response()->json([
            'success' => true,
            'message' => 'Đánh giá đã được gửi, chờ duyệt',
            'data' => $review
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $review = Review::where('user_id', auth()->id())
                        ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:255',
            'comment' => 'required|string',
            'images' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        $review->update([
            'rating' => $request->rating,
            'title' => $request->title,
            'comment' => $request->comment,
            'images' => $request->images ?? $review->images,
            'status' => 'pending', // Reset to pending after update
        ]);

        $review->load(['user', 'tour', 'booking']);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật đánh giá thành công',
            'data' => $review
        ]);
    }

    public function destroy($id)
    {
        $review = Review::where('user_id', auth()->id())
                        ->findOrFail($id);
        
        $review->delete();

        return response()->json([
            'success' => true,
            'message' => 'Xóa đánh giá thành công'
        ]);
    }

    // Admin methods
    public function approve($id)
    {
        $review = Review::findOrFail($id);
        $review->update(['status' => 'approved']);

        return response()->json([
            'success' => true,
            'message' => 'Duyệt đánh giá thành công',
            'data' => $review
        ]);
    }

    public function reject($id)
    {
        $review = Review::findOrFail($id);
        $review->update(['status' => 'rejected']);

        return response()->json([
            'success' => true,
            'message' => 'Từ chối đánh giá thành công',
            'data' => $review
        ]);
    }
}

