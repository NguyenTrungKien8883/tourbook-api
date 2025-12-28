<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\Booking;
use App\Models\User;
use App\Models\Hotel;
use App\Models\Vehicle;
use App\Models\Category;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_revenue' => Booking::where('payment_status', 'paid')->sum('total_price'),
            'total_tours' => Tour::count(),
            'total_hotels' => Hotel::count(),
            'total_vehicles' => Vehicle::count(),
            'total_bookings' => Booking::count(),
            'pending_bookings' => Booking::where('status', 'pending')->count(),
            'confirmed_bookings' => Booking::where('status', 'confirmed')->count(),
            'cancelled_bookings' => Booking::where('status', 'cancelled')->count(),
            'completed_bookings' => Booking::where('status', 'completed')->count(),
            'total_participants' => Booking::where('status', '!=', 'cancelled')->sum('participants'),
            'featured_tours' => Tour::where('featured', true)->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    public function statistics()
    {
        $stats = [
            'tours' => [
                'total' => Tour::count(),
                'active' => Tour::where('status', 'active')->count(),
                'featured' => Tour::where('featured', true)->count(),
                'available' => Tour::where('available_slots', '>', 0)->count(),
            ],
            'bookings' => [
                'total' => Booking::count(),
                'pending' => Booking::where('status', 'pending')->count(),
                'confirmed' => Booking::where('status', 'confirmed')->count(),
                'cancelled' => Booking::where('status', 'cancelled')->count(),
                'completed' => Booking::where('status', 'completed')->count(),
            ],
            'revenue' => [
                'total' => Booking::where('payment_status', 'paid')->sum('total_price'),
                'this_month' => Booking::where('payment_status', 'paid')
                    ->whereMonth('booking_date', now()->month)
                    ->whereYear('booking_date', now()->year)
                    ->sum('total_price'),
                'last_month' => Booking::where('payment_status', 'paid')
                    ->whereMonth('booking_date', now()->subMonth()->month)
                    ->whereYear('booking_date', now()->subMonth()->year)
                    ->sum('total_price'),
            ],
            'users' => [
                'total' => User::count(),
                'active' => User::where('status', 'active')->count(),
                'admins' => User::where('role', 'admin')->count(),
                'regular_users' => User::where('role', 'user')->count(),
            ],
            'hotels' => [
                'total' => Hotel::count(),
                'active' => Hotel::where('status', 'active')->count(),
            ],
            'vehicles' => [
                'total' => Vehicle::count(),
                'active' => Vehicle::where('status', 'active')->count(),
            ],
            'categories' => [
                'total' => Category::count(),
                'active' => Category::where('status', 'active')->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    public function recentBookings()
    {
        $bookings = Booking::with(['user', 'tour', 'selectedHotel'])
                          ->orderBy('booking_date', 'desc')
                          ->limit(10)
                          ->get();

        return response()->json([
            'success' => true,
            'data' => $bookings
        ]);
    }

    public function popularTours()
    {
        $tours = Tour::with(['vehicle', 'category', 'hotels'])
                    ->withCount('bookings')
                    ->orderBy('bookings_count', 'desc')
                    ->limit(5)
                    ->get();

        return response()->json([
            'success' => true,
            'data' => $tours
        ]);
    }

    public function monthlyRevenue()
    {
        $revenue = Booking::byPaymentStatus('paid')
                         ->selectRaw('MONTH(booking_date) as month, SUM(total_price) as revenue')
                         ->whereYear('booking_date', now()->year)
                         ->groupBy('month')
                         ->orderBy('month')
                         ->get();

        return response()->json([
            'success' => true,
            'data' => $revenue
        ]);
    }

    public function bookingStatusChart()
    {
        $statusData = Booking::selectRaw('status, COUNT(*) as count')
                            ->groupBy('status')
                            ->get();

        return response()->json([
            'success' => true,
            'data' => $statusData
        ]);
    }

    public function categoryStats()
    {
        $categoryStats = Category::withCount('tours')
                                ->active()
                                ->get();

        return response()->json([
            'success' => true,
            'data' => $categoryStats
        ]);
    }
}

