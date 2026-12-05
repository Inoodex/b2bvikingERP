<?php

namespace App\Http\Controllers\Backend;

use App\DataTables\ReviewDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Review\StoreReviewRequest;
use App\Http\Requests\Backend\Review\ToggleReviewStatusRequest;
use App\Models\Review;
use App\Services\ReviewManagementService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function __construct(protected ReviewManagementService $reviewService)
    {
    }

    /**
     * View all reviews management page for admin.
     */
    public function index(ReviewDataTable $dataTable)
    {
        if (!$this->reviewService->reviewsTableExists()) {
            return redirect()->route('admin.dashboard')->with('error', 'Reviews table not found. Please run migration.');
        }

        return $dataTable->render('backend.reviews.index', $this->reviewService->getAdminIndexData());
    }

    /**
     * Get single review details for modal.
     */
    public function show(Review $review)
    {
        return response()->json([
            'status' => 'success',
            'review' => $this->reviewService->formatReviewDetail($review),
        ]);
    }

    /**
     * Change review publication status (Published / Hidden).
     */
    public function changeStatus(ToggleReviewStatusRequest $request)
    {
        $this->reviewService->toggleStatus((int) $request->validated('id'), $request->validated('status'));

        return response()->json([
            'status' => 'success',
            'message' => __('Review status updated successfully!'),
        ]);
    }

    /**
     * Store or update a review/rating (Customer).
     */
    public function store(StoreReviewRequest $request)
    {
        if (!$this->reviewService->reviewsTableExists()) {
            return response()->json(['status' => 'error', 'message' => 'Reviews system not initialized.'], 503);
        }

        $validated = $request->validated();

        try {
            $result = $this->reviewService->storeOrUpdateCustomerReview(
                (int) Auth::id(),
                (int) $validated['product_id'],
                (int) $validated['rating'],
                $validated['comment'] ?? null
            );

            return response()->json([
                'status' => 'success',
                'message' => $result['created'] ? 'Review added successfully' : 'Review updated successfully',
                'data' => $result['review'],
            ], $result['created'] ? 201 : 200);
        } catch (QueryException $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error saving review.'], 503);
        }
    }

    /**
     * Get all published reviews for a product with rating-wise breakdown.
     */
    public function getProductReviews($productId, Request $request)
    {
        if (!$this->reviewService->reviewsTableExists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Reviews system not initialized.',
                'reviews' => [],
            ], 503);
        }

        try {
            $ratingFilter = $request->filled('rating') ? (int) $request->rating : null;
            $payload = $this->reviewService->getProductReviewsBreakdown((int) $productId, $ratingFilter);

            return response()->json(array_merge(['status' => 'success'], $payload));
        } catch (QueryException $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error.'], 503);
        }
    }

    /**
     * Get current user's review for a product.
     */
    public function getUserProductReview($productId)
    {
        if (!$this->reviewService->reviewsTableExists()) {
            return response()->json(['status' => 'success', 'review' => null], 200);
        }

        try {
            $review = Review::where('product_id', $productId)
                ->where('user_id', Auth::id())
                ->first();

            return response()->json([
                'status' => 'success',
                'review' => $review ? [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                ] : null,
            ]);
        } catch (QueryException $e) {
            return response()->json(['status' => 'success', 'review' => null], 200);
        }
    }

    /**
     * Delete a review (Admin can delete any review, User can delete own review).
     */
    public function destroy($reviewId)
    {
        if (!$this->reviewService->reviewsTableExists()) {
            return response()->json(['status' => 'error', 'message' => 'Reviews system not initialized.'], 503);
        }

        try {
            $review = Review::findOrFail($reviewId);
            $currentUser = Auth::user();
            $isStaffOrAdmin = $currentUser && ($currentUser->isStaff() || $currentUser->hasRole(['Admin', 'Super Admin']));

            if (!$isStaffOrAdmin && $review->user_id !== Auth::id()) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
            }

            $review->delete();

            return response()->json([
                'status' => 'success',
                'message' => __('Deleted Successfully!'),
            ]);
        } catch (QueryException $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error.'], 503);
        }
    }

    /**
     * Get best rated products (for reporting).
     */
    public function bestRatedProducts()
    {
        if (!$this->reviewService->reviewsTableExists()) {
            return response()->json(['status' => 'success', 'products' => []], 200);
        }

        try {
            return response()->json([
                'status' => 'success',
                'products' => $this->reviewService->getBestRatedProducts(20),
            ], 200);
        } catch (QueryException $e) {
            return response()->json(['status' => 'success', 'products' => []], 200);
        }
    }
}
