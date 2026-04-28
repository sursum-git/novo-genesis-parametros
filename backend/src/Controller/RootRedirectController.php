<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;

final class RootRedirectController
{
    #[Route('/', name: 'app_root_redirect', methods: ['GET'])]
    public function __invoke(): RedirectResponse
    {
        return new RedirectResponse('/api', 302);
    }
}
