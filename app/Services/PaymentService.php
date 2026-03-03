<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;

class PaymentService
{
    public function __construct(private UserRepository $users)
    {
    }

    public function createCheckoutSession(string $plan): ?array
    {
        $prices = [
            'year' => 8000,
            'three-months' => 3000,
            'monthly' => 1300,
        ];

        if (!isset($prices[$plan])) {
            return null;
        }

        $frontend = (string) env('FRONTEND_URL', 'http://localhost:3000');

        return [
            'url' => $frontend.'/promote/success?plan='.$plan,
        ];
    }

    public function confirmSponsorship(User $user): void
    {
        $user->sponsored = true;
        $this->users->save($user);
    }
}

