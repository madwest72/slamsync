<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    public function testPublicPagesAreAccessible(): void
    {
        $client = static::createClient();

        foreach (['/', '/teams', '/games', '/leaderboard', '/login', '/register'] as $path) {
            $client->request('GET', $path);
            self::assertResponseIsSuccessful(sprintf('La route publique "%s" devrait répondre 200 OK.', $path));
        }
    }

    public function testProtectedPagesRedirectAnonymousUsersToLogin(): void
    {
        $client = static::createClient();

        foreach (['/my-team', '/my-predictions'] as $path) {
            $client->request('GET', $path);
            self::assertResponseRedirects('/login', null, sprintf('La route protégée "%s" devrait rediriger vers /login.', $path));
        }
    }
}
