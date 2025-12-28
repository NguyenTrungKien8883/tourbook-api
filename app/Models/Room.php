<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'hotel_id', 'name', 'price', 'capacity', 'quantity', 
        'size', 'view', 'bed_type', 'amenities', 'images', 'status'
    ];

    protected $casts = [
        'amenities' => 'array',
        'images' => 'array',
    ];

    // Quan hệ ngược lại: Phòng thuộc về 1 Khách sạn
    public function hotel()
    {
        return $this->belongsTo(Hotel::class);
    }
}