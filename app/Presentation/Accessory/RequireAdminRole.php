<?php

declare(strict_types=1);

namespace App\Presentation\Accessory;


/**
 * Trait to enforce user authentication.
 * Redirects unauthenticated users to the sign-in page.
 */
trait RequireAdminRole
{
    /**
     * Injects the requirement for a logged-in user.
     * Attaches a callback to the startup event of the presenter.
     */
    public function injectRequireAdminRole(): void
    {
        $this->onStartup[] = function () {
            $user = $this->getUser();
            // If the user isn't logged in or doesn't have admin role, redirect them to the sign-in page
            if ($user->isLoggedIn() && $user->getRoles() === ['admin']) {
                return;
            } elseif ($user->getLogoutReason() === $user::LogoutInactivity) {
                $this->flashMessage('You have been signed out due to inactivity. Please sign in again.');
                $this->redirect('Sign:in', ['backlink' => $this->storeRequest()]);
            } else {
                $this->redirect('Sign:in');
            }
        };
    }
}
