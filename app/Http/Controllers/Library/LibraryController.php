<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\ReadingProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    /**
     * Get user's favorites.
     */
    public function getFavorites(Request $request): JsonResponse
    {
        $favorites = Favorite::with('ebook.categories')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'data' => $favorites->map(function ($fav) {
                return [
                    'id' => $fav->id,
                    'ebook_id' => $fav->ebook_id,
                    'ebook' => $fav->ebook,
                    'created_at' => $fav->created_at,
                ];
            }),
        ]);
    }

    /**
     * Add ebook to favorites.
     */
    public function addFavorite(Request $request, int $ebookId): JsonResponse
    {
        $user = $request->user();
        $ebook = Ebook::findOrFail($ebookId);

        $favorite = Favorite::firstOrCreate([
            'user_id' => $user->id,
            'ebook_id' => $ebookId,
        ]);

        return response()->json([
            'message' => 'Ajouté aux favoris',
            'favorite' => $favorite,
        ], 201);
    }

    /**
     * Remove ebook from favorites.
     */
    public function removeFavorite(Request $request, int $ebookId): JsonResponse
    {
        $favorite = Favorite::where('user_id', $request->user()->id)
            ->where('ebook_id', $ebookId)
            ->firstOrFail();

        $favorite->delete();

        return response()->json([
            'message' => 'Retiré des favoris',
        ]);
    }

    /**
     * Get user's reading progress.
     */
    public function getReadingProgress(Request $request): JsonResponse
    {
        $progress = ReadingProgress::with('ebook.categories')
            ->where('user_id', $request->user()->id)
            ->orderBy('last_read_at', 'desc')
            ->get();

        return response()->json([
            'data' => $progress,
        ]);
    }

    /**
     * Update reading progress.
     */
    public function updateReadingProgress(Request $request): JsonResponse
    {
        $request->validate([
            'ebook_id' => 'required|exists:ebooks,id',
            'current_page' => 'required|integer|min:1',
        ]);

        $progress = ReadingProgress::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'ebook_id' => $request->ebook_id,
            ],
            [
                'current_page' => $request->current_page,
                'last_read_at' => now(),
                'is_completed' => $request->current_page >= Ebook::find($request->ebook_id)->total_pages,
            ]
        );

        return response()->json([
            'message' => 'Progression mise à jour',
            'progress' => $progress,
        ]);
    }

    /**
     * Get recently read ebooks.
     */
    public function getRecent(Request $request): JsonResponse
    {
        $recent = ReadingProgress::with('ebook.categories')
            ->where('user_id', $request->user()->id)
            ->orderBy('last_read_at', 'desc')
            ->take(20)
            ->get()
            ->map(function ($progress) {
                return $progress->ebook;
            })
            ->filter();

        return response()->json([
            'data' => $recent->values(),
        ]);
    }
}
