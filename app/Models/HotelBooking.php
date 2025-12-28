<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBooking extends Model
{
    use HasFactory;

    // QUAN TRỌNG: Phải khai báo đầy đủ các cột này mới lưu được
    protected $fillable = [
        'booking_code', 
        'user_id', 
        'hotel_id', 
        'room_id',
        'check_in_date', 
        'check_out_date', 
        'total_nights', 
        'quantity', 
        'total_price',
        'guest_name', 
        'guest_phone', 
        'guest_email', 
        'special_requests',
        'status', 
        'payment_status', 
        'payment_method'
    ];

    public function hotel() { return $this->belongsTo(Hotel::class); }
    public function room() { return $this->belongsTo(Room::class); }
    public function user() { return $this->belongsTo(User::class); }
}