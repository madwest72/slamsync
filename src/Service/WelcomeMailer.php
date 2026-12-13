<?php

namespace App\Service;

use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

final class WelcomeMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function send(User $user): void
    {
        $recipient = $user->getEmail();
        if (null === $recipient || '' === $recipient) {
            return;
        }

        $email = (new TemplatedEmail())
            ->from(new Address('no-reply@slamsync.local', 'SlamSync NBA'))
            ->to(new Address($recipient, (string) $user->getUsername()))
            ->subject('Bienvenue sur SlamSync ! 🏀')
            ->htmlTemplate('emails/welcome.html.twig')
            ->context([
                'user' => $user,
            ]);

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            // Ne bloque jamais l'inscription si le serveur SMTP est temporairement indisponible
            $this->logger->error('Échec d\'envoi du WelcomeMail : '.$e->getMessage(), [
                'user_id' => $user->getId(),
            ]);
        }
    }
}
