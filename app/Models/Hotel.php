<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hotel extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'rating',
        'price_per_night',
        'image',
        'description',
        'location',
        'address',
        'amenities',
        'contact_phone',
        'contact_email',
        'status',
    ];

    protected $casts = [
        'amenities' => 'array',
        'price_per_night' => 'decimal:2',
    ];

    // ==========================================
    // Relationships (Các mối quan hệ)
    // ==========================================

    // 1. Quan hệ với Tour (Nhiều - Nhiều)
    public function tours()
    {
        return $this->belongsToMany(Tour::class, 'tour_hotels')
                    ->withPivot('is_default');
    }

    // 2. Quan hệ với Đặt Tour (Một khách sạn có nhiều đơn đặt tour chọn nó)
    public function bookings()
    {
        return $this->hasMany(Booking::class, 'selected_hotel_id');
    }

    // 3. QUAN TRỌNG: Quan hệ với Phòng (Một khách sạn có nhiều loại phòng)
    // Dùng cho chức năng Đặt phòng riêng
    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    // ==========================================
    // Scopes (Các hàm lọc dữ liệu nhanh)
    // ==========================================

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByRating($query, $rating)
    {
        return $query->where('rating', $rating);
    }

    public function scopeByLocation($query, $location)
    {
        return $query->where('location', 'like', "%{$location}%");
    }

    public function scopePriceRange($query, $minPrice, $maxPrice)
    {
        return $query->whereBetween('price_per_night', [$minPrice, $maxPrice]);
    }

    // ==========================================
    // Accessors (Tự động định dạng dữ liệu khi lấy ra)
    // ==========================================

    // VD: $hotel->formatted_price sẽ ra "1.200.000 VNĐ/đêm"
    public function getFormattedPriceAttribute()
    {
        return number_format($this->price_per_night, 0, ',', '.') . ' VNĐ/đêm';
    }

    // VD: $hotel->stars sẽ ra "★★★★★"
    public function getStarsAttribute()
    {
        return str_repeat('★', $this->rating) . str_repeat('☆', 5 - $this->rating);
    }
}