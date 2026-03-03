<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;

class SettingsService
{
    public function __construct(private UserRepository $users)
    {
    }

    public function editInfo(User $user, string $info, string $newInfo): User
    {
        if ($info === 'email') {
            $shown = $user->shown_informations ?? [];
            $shown['shownEmail'] = $newInfo;
            $user->shown_informations = $shown;
        }

        if ($info === 'phone') {
            $phones = $user->phones ?? [];
            if (count($phones) > 0) {
                $phones[0] = $newInfo;
            } else {
                $phones[] = $newInfo;
            }
            $user->phones = $phones;
        }

        if ($info === 'website') {
            $websites = $user->websites ?? [];
            if (count($websites) > 0) {
                $websites[0] = $newInfo;
            } else {
                $websites[] = $newInfo;
            }
            $user->websites = $websites;
        }

        $this->users->save($user);

        return $user;
    }

    public function disableInfoShow(User $user, string $info): User
    {
        $shown = $user->shown_informations ?? [];
        $map = [
            'email' => 'email',
            'location' => 'address',
            'phone' => 'phone',
            'website' => 'website',
        ];

        if (isset($map[$info])) {
            $shown[$map[$info]] = false;
        }

        $allHidden = !($shown['email'] ?? false)
            && !($shown['address'] ?? false)
            && !($shown['phone'] ?? false)
            && !($shown['website'] ?? false);

        if ($allHidden) {
            $shown['aboutMeInformations'] = false;
        }

        $user->shown_informations = $shown;
        $this->users->save($user);

        return $user;
    }
}

