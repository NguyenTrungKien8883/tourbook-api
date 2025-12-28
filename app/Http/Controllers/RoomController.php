<?php

namespace App\Http\Controllers; // <--- ĐÃ SỬA THÀNH ROOT NAMESPACE

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Room;
use Illuminate\Support\Facades\Validator;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $query = Room::query();
        if ($request->has('hotel_id')) {
            $query->where('hotel_id', $request->hotel_id);
        }
        return response()->json(['success' => true, 'data' => $query->get()]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'hotel_id' => 'required|exists:hotels,id',
            'name' => 'required',
            'price' => 'required|numeric',
            'quantity' => 'required|integer',
        ]);

        if ($validator->fails()) return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);

        $room = Room::create($request->all());
        return response()->json(['success' => true, 'message' => 'Thêm phòng thành công', 'data' => $room]);
    }

    public function update(Request $request, $id)
    {
        $room = Room::find($id);
        if ($room) {
            $room->update($request->all());
            return response()->json(['success' => true, 'message' => 'Cập nhật thành công']);
        }
        return response()->json(['success' => false, 'message' => 'Không tìm thấy phòng']);
    }

    public function destroy($id)
    {
        Room::destroy($id);
        return response()->json(['success' => true, 'message' => 'Đã xóa phòng']);
    }
}