<?php

namespace App\Services;

use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\ReviewVote;
use App\Models\User;
use App\Models\UserRating;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;

class ReviewService
{
    public function __construct(
        private ReviewRepository $reviews,
        private UserRepository $users
    ) {
    }

    public function addNewComment(string $hostUsername, string $guestUsername, string $comment): array
    {
        if ($hostUsername === '' || $guestUsername === '' || $comment === '') {
            return ['error' => 'missing_data'];
        }

        $host = $this->users->findByUsername($hostUsername);
        $guest = $this->users->findByUsername($guestUsername);

        if (!$host || !$guest) {
            return ['error' => 'user_not_found'];
        }

        $newComment = $this->reviews->createComment([
            'user_id' => $guest->id,
            'entity_id' => $host->id,
            'text' => $comment,
            'rating' => 0,
        ]);

        $loaded = $this->reviews->findCommentWithRelations($newComment->id);

        return ['data' => $this->presentComment($loaded)];
    }

    public function loadComments(string $username): array
    {
        if ($username === '') {
            return ['error' => 'missing_user'];
        }

        $host = $this->users->findByUsername($username);
        if (!$host) {
            return ['error' => 'user_not_found'];
        }

        $comments = $this->reviews->listCommentsForEntity($host->id)
            ->map(fn (Review $review) => $this->presentComment($review))
            ->all();

        return ['data' => $comments];
    }

    public function voteReview(User $authUser, int $commentId, int $vote): array
    {
        if ($commentId <= 0 || !in_array($vote, [1, -1], true)) {
            return ['error' => 'invalid_data'];
        }

        $review = $this->reviews->findCommentById($commentId);
        if (!$review) {
            return [
                'success' => false,
                'message' => 'Komentar nije pronadjen',
                'rating' => null,
                'vote' => 0,
            ];
        }

        $existing = $this->reviews->findVote($review->id, $authUser->id);
        $voteResponse = $vote;

        if ($existing) {
            if ((int) $existing->vote === $vote) {
                $review->rating -= $vote;
                $this->reviews->deleteVote($existing);
                $message = 'Glas uklonjen';
                $voteResponse = 0;
            } else {
                $review->rating += (2 * $vote);
                $existing->vote = $vote;
                $existing->save();
                $message = 'Glas promenjen';
            }
        } else {
            $this->reviews->createVote([
                'review_id' => $review->id,
                'user_id' => $authUser->id,
                'vote' => $vote,
            ]);
            $review->rating += $vote;
            $message = 'Glas dodat';
        }

        $this->reviews->saveComment($review);

        return [
            'success' => true,
            'message' => $message,
            'rating' => $review->rating,
            'vote' => $voteResponse,
        ];
    }

    public function addNewReply(int $commentId, string $guestUsername, string $reply): array
    {
        if ($commentId <= 0 || $guestUsername === '' || $reply === '') {
            return ['error' => 'missing_data'];
        }

        $comment = $this->reviews->findCommentById($commentId);
        $guest = $this->users->findByUsername($guestUsername);

        if (!$comment || !$guest) {
            return ['error' => 'not_found'];
        }

        $this->reviews->createReply([
            'review_id' => $comment->id,
            'user_id' => $guest->id,
            'text' => $reply,
            'created_at' => now(),
        ]);

        $updated = $this->reviews->findCommentWithRelations($comment->id);

        return ['data' => $this->presentComment($updated)];
    }

    public function loadReplies(int $commentId): array
    {
        if ($commentId <= 0) {
            return ['error' => 'missing_comment'];
        }

        $replies = $this->reviews->listRepliesForComment($commentId)
            ->map(function (ReviewReply $reply) {
                return [
                    'userId' => [
                        'username' => $reply->user?->username,
                        'profileImage' => $reply->user?->profile_image ?? 'false',
                    ],
                    'text' => $reply->text,
                    'createdAt' => optional($reply->created_at)->toISOString(),
                ];
            })
            ->values()
            ->all();

        return ['data' => $replies];
    }

    public function addNewRating(User $authUser, string $hostUsername, int $rating, string $recommendation): array
    {
        if ($hostUsername === '' || $rating <= 0 || $recommendation === '') {
            return ['error' => 'missing_data'];
        }

        $host = $this->users->findByUsername($hostUsername);
        if (!$host) {
            return ['error' => 'host_not_found'];
        }

        $exists = $this->reviews->hasUserRatingForHost($host->id, $authUser->id);
        if ($exists) {
            return ['success' => false, 'message' => 'You have already reviewed this handyman.'];
        }

        $this->reviews->createUserRating([
            'host_user_id' => $host->id,
            'guest_user_id' => $authUser->id,
            'rating' => $rating,
            'recommendation' => $recommendation,
        ]);

        return ['success' => true, 'message' => 'Review added successfully.', 'host' => $host];
    }

    public function loadRatings(string $hostUsername): array
    {
        if ($hostUsername === '') {
            return ['error' => 'missing_user'];
        }

        $host = $this->users->findByUsername($hostUsername);
        if (!$host) {
            return ['error' => 'user_not_found'];
        }

        $ratings = $this->reviews->listRatingsForHost($host->id)
            ->map(function (UserRating $row) {
                return [
                    'userId' => (string) $row->guest?->id,
                    'username' => $row->guest?->username,
                    'name' => $row->guest?->username,
                    'profileImage' => $row->guest?->profile_image ?? 'false',
                    'rating' => $row->rating,
                    'recommendation' => $row->recommendation,
                    'createdAt' => optional($row->created_at)->toISOString(),
                ];
            })
            ->all();

        return ['data' => $ratings];
    }

    private function presentComment(?Review $review): array
    {
        if (!$review) {
            return [];
        }

        $votes = $review->votes->map(fn (ReviewVote $vote) => [
            'userId' => (string) $vote->user_id,
            'vote' => (int) $vote->vote,
        ])->values();

        return [
            '_id' => (string) $review->id,
            'userId' => [
                'username' => $review->user?->username,
                'profileImage' => $review->user?->profile_image ?? 'false',
            ],
            'text' => $review->text,
            'replies' => $review->replies->map(function (ReviewReply $reply) {
                return [
                    'userId' => [
                        'username' => $reply->user?->username,
                        'profileImage' => $reply->user?->profile_image ?? 'false',
                    ],
                    'text' => $reply->text,
                    'createdAt' => optional($reply->created_at)->toISOString(),
                ];
            })->values(),
            'repliesCount' => $review->replies->count(),
            'rating' => (int) $review->rating,
            'voters' => $votes,
            'createdAt' => optional($review->created_at)->toISOString(),
        ];
    }
}

