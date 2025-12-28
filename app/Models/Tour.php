<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tour extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'destination',
        'duration',
        'base_price',
        'max_participants',
        'available_slots',
        'images',
        'highlights',
        'itinerary',
        'departure_date',
        'return_date',
        'vehicle_id',
        'category_id',
        'featured',
        'status',
        'created_by',
    ];

    protected $casts = [
        'images' => 'array',
        'highlights' => 'array',
        'itinerary' => 'array',
        'departure_date' => 'date',
        'return_date' => 'date',
        'base_price' => 'decimal:2',
        'featured' => 'boolean',
    ];

    // Relationships
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hotels()
    {
        return $this->belongsToMany(Hotel::class, 'tour_hotels')
                    ->withPivot('is_default');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeByDestination($query, $destination)
    {
        return $query->where('destination', 'like', "%{$destination}%");
    }

    public function scopeAvailable($query)
    {
        return $query->where('available_slots', '>', 0);
    }

    // Accessors
    public function getFormattedPriceAttribute()
    {
        return number_format($this->base_price, 0, ',', '.') . ' VNĐ';
    }

    public function getDurationTextAttribute()
    {
        return $this->duration . ' ngày ' . ($this->duration - 1) . ' đêm';
    }

    public function getDefaultHotelAttribute()
    {
        return $this->hotels()->wherePivot('is_default', true)->first();
    }
}

