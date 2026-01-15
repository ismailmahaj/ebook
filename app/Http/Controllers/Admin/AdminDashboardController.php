<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\User;
use App\Models\EbookView;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    /**
     * Get dashboard statistics.
     */
    public function stats(): JsonResponse
    {
        $totalEbooks = Ebook::count();
        $activeEbooks = Ebook::where('is_active', true)->count();
        $totalUsers = User::count();
        $totalViews = EbookView::count();
        $uniqueViews = EbookView::distinct('user_id', 'ip_address')->count();

        // Recent ebooks (last 5)
        $recentEbooks = Ebook::latest()->take(5)->get();

        // Most viewed ebooks (top 5)
        $mostViewed = Ebook::withCount('views')
            ->orderBy('views_count', 'desc')
            ->take(5)
            ->get();

        return response()->json([
            'total_ebooks' => $totalEbooks,
            'active_ebooks' => $activeEbooks,
            'total_users' => $totalUsers,
            'total_views' => $totalViews,
            'unique_views' => $uniqueViews,
            'recent_ebooks' => $recentEbooks,
            'most_viewed' => $mostViewed,
        ]);
    }
}
