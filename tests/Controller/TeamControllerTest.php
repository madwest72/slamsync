<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TeamControllerTest extends WebTestCase
{
    public function testTeamsIndexIsSuccessful(): void
    {
        $client = static::createClient();
        $client->request('GET', '/teams');

        self::assertResponseIsSuccessful();
    }
}
