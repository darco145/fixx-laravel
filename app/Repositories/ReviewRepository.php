<?php

namespace App\Repositories;

use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\ReviewVote;
use App\Models\UserRating;
use Illuminate\Support\Collection;

class ReviewRepository
{
    public function createComment(array $data): Review
    {
        return Review::create($data);
    }

    public function findCommentById(int $id): ?Review
    {
        return Review::find($id);
    }

    public function findCommentWithRelations(int $id): ?Review
    {
        return Review::with(['user', 'replies.user', 'votes'])->find($id);
    }

    public function listCommentsForEntity(int $entityId): Collection
    {
        return Review::query()
            ->where('entity_id', $entityId)
            ->with(['user', 'replies.user', 'votes'])
            ->orderByDesc('created_at')
            ->get();
    }

    public function findVote(int $reviewId, int $userId): ?ReviewVote
    {
        return ReviewVote::query()
            ->where('review_id', $reviewId)
            ->where('user_id', $userId)
            ->first();
    }

    public function createVote(array $data): ReviewVote
    {
        return ReviewVote::create($data);
    }

    public function deleteVote(ReviewVote $vote): void
    {
        $vote->delete();
    }

    public function saveComment(Review $review): void
    {
        $review->save();
    }

    public function createReply(array $data): ReviewReply
    {
        return ReviewReply::create($data);
    }

    public function listRepliesForComment(int $commentId): Collection
    {
        $comment = Review::with('replies.user')->find($commentId);

        return $comment?->replies ?? collect();
    }

    public function hasUserRatingForHost(int $hostUserId, int $guestUserId): bool
    {
        return UserRating::query()
            ->where('host_user_id', $hostUserId)
            ->where('guest_user_id', $guestUserId)
            ->exists();
    }

    public function createUserRating(array $data): UserRating
    {
        return UserRating::create($data);
    }

    public function listRatingsForHost(int $hostUserId): Collection
    {
        return UserRating::query()
            ->where('host_user_id', $hostUserId)
            ->with('guest')
            ->orderByDesc('created_at')
            ->get();
    }
}

