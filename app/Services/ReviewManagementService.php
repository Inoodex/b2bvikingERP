<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReviewManagementService
{
    public function reviewsTableExists(): bool
    {
        try {
            return Schema::hasTable('reviews');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Gather KPI summary and filter dropdown data for admin reviews index.
     *
     * @return array<string, mixed>
     */
    public function getAdminIndexData(): array
    {
        $totalReviews = Review::count();
        $publishedReviews = Review::where('status', 1)->count();
        $hiddenReviews = Review::where('status', 0)->count();
        $averageRating = round((float) (Review::where('status', 1)->avg('rating') ?? 0), 2);
        $fiveStarCount = Review::where('rating', 5)->count();

        $categories = Category::whereHas('products.reviews')
            ->select('categories.id', 'categories.name')
            ->join('products', 'products.category_id', '=', 'categories.id')
            ->join('reviews', 'reviews.product_id', '=', 'products.id')
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('categories.name')
            ->get();

        $productsWithReviews = Product::select('products.id', 'products.name', 'products.sku', 'products.product_number', 'products.category_id')
            ->whereHas('reviews')
            ->withMax('reviews', 'created_at')
            ->orderByDesc('reviews_max_created_at')
            ->get();

        return compact(
            'totalReviews',
            'publishedReviews',
            'hiddenReviews',
            'averageRating',
            'fiveStarCount',
            'categories',
            'productsWithReviews'
        );
    }

    /**
     * Format single review payload for modal inspection.
     *
     * @return array<string, mixed>
     */
    public function formatReviewDetail(Review $review): array
    {
        $review->load(['product.category', 'user']);

        return [
            'id' => $review->id,
            'rating' => $review->rating,
            'comment' => $review->comment ?: 'No written comment provided.',
            'status' => (bool) $review->status,
            'created_at' => $review->created_at->format('M d, Y h:i A'),
            'created_ago' => $review->created_at->diffForHumans(),
            'product' => [
                'id' => $review->product?->id,
                'name' => $review->product?->name ?? 'Product Deleted',
                'sku' => $review->product?->sku ?? $review->product?->product_number ?? 'N/A',
                'category' => $review->product?->category?->name ?? 'N/A',
                'thumb_image' => (!empty($review->product?->thumb_image) && (str_starts_with($review->product->thumb_image, 'http') || file_exists(public_path($review->product->thumb_image))))
                    ? (str_starts_with($review->product->thumb_image, 'http') ? $review->product->thumb_image : asset($review->product->thumb_image))
                    : asset('uploads/no-image.svg'),
                'url' => $review->product ? route('product.details', $review->product->slug) : '#',
            ],
            'user' => [
                'id' => $review->user?->id,
                'name' => $review->user?->name ?? 'Deleted User',
                'email' => $review->user?->email ?? 'N/A',
                'outlet_name' => $review->user?->outlet_name ?? 'Standard Customer',
                'phone' => $review->user?->phone ?? 'N/A',
            ],
        ];
    }

    public function toggleStatus(int $reviewId, mixed $status): Review
    {
        $review = Review::findOrFail($reviewId);
        $review->status = filter_var($status, FILTER_VALIDATE_BOOLEAN);
        $review->save();

        return $review;
    }

    /**
     * Store or update a customer review for a product.
     *
     * @return array{review: Review, created: bool}
     */
    public function storeOrUpdateCustomerReview(int $userId, int $productId, int $rating, ?string $comment): array
    {
        $existingReview = Review::where('product_id', $productId)
            ->where('user_id', $userId)
            ->first();

        if ($existingReview) {
            $existingReview->update([
                'rating' => $rating,
                'comment' => $comment,
                'status' => 1,
            ]);

            return ['review' => $existingReview, 'created' => false];
        }

        $review = Review::create([
            'product_id' => $productId,
            'user_id' => $userId,
            'rating' => $rating,
            'comment' => $comment,
            'status' => 1,
        ]);

        return ['review' => $review, 'created' => true];
    }

    /**
     * Get published product review breakdown + filtered list.
     *
     * @return array<string, mixed>
     */
    public function getProductReviewsBreakdown(int $productId, ?int $ratingFilter = null): array
    {
        $product = Product::findOrFail($productId);
        $baseQuery = Review::where('product_id', $productId)->where('status', 1);

        $totalPublished = (clone $baseQuery)->count();
        $averageRating = round((float) ((clone $baseQuery)->avg('rating') ?? 0), 1);

        $counts = (clone $baseQuery)
            ->selectRaw('rating, count(*) as count')
            ->groupBy('rating')
            ->pluck('count', 'rating')
            ->toArray();

        $breakdown = [];
        for ($star = 5; $star >= 1; $star--) {
            $starCount = (int) ($counts[$star] ?? 0);
            $breakdown[$star] = [
                'star' => $star,
                'count' => $starCount,
                'percentage' => $totalPublished > 0 ? round(($starCount / $totalPublished) * 100, 1) : 0,
            ];
        }

        $reviewQuery = (clone $baseQuery)->with('user');
        if ($ratingFilter && in_array($ratingFilter, [1, 2, 3, 4, 5], true)) {
            $reviewQuery->where('rating', $ratingFilter);
        }

        $reviews = $reviewQuery->latest('created_at')
            ->get()
            ->map(fn ($review) => [
                'id' => $review->id,
                'user' => $review->user?->name ?? 'Verified Buyer',
                'outlet' => $review->user?->outlet_name ?? null,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at->diffForHumans(),
                'created_date' => $review->created_at->format('M d, Y'),
            ]);

        return [
            'product' => ['id' => $product->id, 'name' => $product->name],
            'average_rating' => $averageRating,
            'total_reviews' => $totalPublished,
            'breakdown' => $breakdown,
            'reviews' => $reviews,
        ];
    }

    /**
     * Get top 20 best-rated active products via SQL aggregates (no N+1/all-catalog load).
     */
    public function getBestRatedProducts(int $limit = 20): \Illuminate\Support\Collection
    {
        return Product::query()
            ->join('reviews', function ($join) {
                $join->on('reviews.product_id', '=', 'products.id')
                    ->where('reviews.status', '=', 1);
            })
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('products.status', 1)
            ->select([
                'products.id',
                'products.name',
                DB::raw('COALESCE(products.sku, products.product_number) as sku'),
                DB::raw("COALESCE(categories.name, 'N/A') as category"),
                DB::raw('ROUND(AVG(reviews.rating), 2) as average_rating'),
                DB::raw('COUNT(reviews.id) as total_reviews'),
            ])
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.product_number', 'categories.name')
            ->orderByDesc('average_rating')
            ->orderByDesc('total_reviews')
            ->limit($limit)
            ->get();
    }
}

