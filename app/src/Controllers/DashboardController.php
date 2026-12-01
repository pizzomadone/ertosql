<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Projects;

final class DashboardController
{
    public function index(): void
    {
        $uid = Auth::id();
        if ($uid !== null) {
            $projects = Projects::listForUser($uid);
            $guest = false;
        } else {
            $g = Auth::guestId(false);
            $projects = $g ? Projects::listForGuest($g) : [];
            $guest = true;
        }
        page('dashboard', [
            'title' => t('dashboard.title'),
            'projects' => $projects,
            'guest' => $guest,
            'noindex' => true,
            'bodyClass' => 'page-dashboard',
            'config' => [
                'csrf' => csrf_token(),
                'base' => url('/'),
                'lang' => \App\I18n::lang(),
                'i18n' => \App\I18n::jsStrings(),
            ],
        ]);
    }
}
