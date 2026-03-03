<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviewService)
    {
    }

    public function addNewComment(Request $request): JsonResponse
    {
        $hostUsername = (string) $request->input('hostUsername', '');
        $guestUsername = (string) $request->input('guestUsername', '');
        $comment = trim((string) $request->input('comment', ''));

        $result = $this->reviewService->addNewComment($hostUsername, $guestUsername, $comment);
        if (($result['error'] ?? null) === 'missing_data') {
            return response()->json(['message' => 'Nedostaju podaci.'], 400);
        }
        if (($result['error'] ?? null) === 'user_not_found') {
            return response()->json(['message' => 'Jedan ili oba korisnika nisu pronadjena.'], 404);
        }

        return response()->json([
            'message' => 'Poruka poslata.',
            'newComment' => $result['data'],
        ], 201);
    }

    public function loadComments(Request $request): JsonResponse
    {
        $username = (string) $request->query('username', '');
        $result = $this->reviewService->loadComments($username);
        if (($result['error'] ?? null) === 'missing_user') {
            return response()->json(['message' => 'Nedostaje korisnik.'], 400);
        }
        if (($result['error'] ?? null) === 'user_not_found') {
            return response()->json(['message' => 'Jedan korisnik nije pronadjen.'], 404);
        }

        return response()->json($result['data'], 201);
    }

    public function voteReview(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->attributes->get('auth_user');
        $commentId = (int) $request->input('commentId');
        $vote = (int) $request->input('vote');

        $result = $this->reviewService->voteReview($authUser, $commentId, $vote);
        if (($result['error'] ?? null) === 'invalid_data') {
            return response()->json(['message' => 'Nedostaje ID komentara ili glas'], 400);
        }
        return response()->json($result);
    }

    public function addNewReply(Request $request): JsonResponse
    {
        $commentId = (int) $request->input('commentId');
        $guestUsername = (string) $request->input('guestUsername', '');
        $reply = trim((string) $request->input('reply', ''));

        $result = $this->reviewService->addNewReply($commentId, $guestUsername, $reply);
        if (($result['error'] ?? null) === 'missing_data') {
            return response()->json(['message' => 'Nedostaju podaci.'], 400);
        }
        if (($result['error'] ?? null) === 'not_found') {
            return response()->json(['message' => 'Jedan ili oba podatka nisu pronadjena.'], 404);
        }

        return response()->json([
            'message' => 'Poruka poslata.',
            'newReply' => $result['data'],
        ], 201);
    }

    public function loadReplies(Request $request): JsonResponse
    {
        $commentId = (int) $request->query('commentId');
        $result = $this->reviewService->loadReplies($commentId);
        if (($result['error'] ?? null) === 'missing_comment') {
            return response()->json(['message' => 'Nedostaje komentar.'], 400);
        }

        return response()->json($result['data'], 201);
    }

    public function addNewRating(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->attributes->get('auth_user');
        $hostUsername = (string) $request->input('hostUsername', '');
        $rating = (int) $request->input('rating');
        $recommendation = trim((string) $request->input('recommendation', ''));

        $result = $this->reviewService->addNewRating($authUser, $hostUsername, $rating, $recommendation);
        if (($result['error'] ?? null) === 'missing_data') {
            return response()->json(['message' => 'Nedostaju podaci.'], 400);
        }
        if (($result['error'] ?? null) === 'host_not_found') {
            return response()->json(['message' => 'Jedan od podatak nije pronadjen.'], 404);
        }
        if (($result['success'] ?? null) === false) {
            return response()->json(['success' => false, 'message' => 'You have already reviewed this handyman.'], 201);
        }
        return response()->json($result, 201);
    }

    public function loadRatings(Request $request): JsonResponse
    {
        $hostUsername = (string) $request->query('hostUsername', '');
        $result = $this->reviewService->loadRatings($hostUsername);
        if (($result['error'] ?? null) === 'missing_user') {
            return response()->json(['message' => 'Nedostaje korisnik.'], 400);
        }
        if (($result['error'] ?? null) === 'user_not_found') {
            return response()->json(['message' => 'Jedan korisnik nije pronadjen.'], 404);
        }

        return response()->json($result['data'], 201);
    }
}
