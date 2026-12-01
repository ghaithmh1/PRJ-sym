<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Attribute\AsTwigFunction;

/**
 * En-têtes de sécurité HTTP ajoutés à chaque réponse.
 *
 * Content-Security-Policy (CSP) : le navigateur n'exécute QUE les scripts de notre domaine,
 * du CDN autorisé, ou les scripts inline portant le "nonce" aléatoire de la requête.
 * Un script injecté par un attaquant (XSS) n'a pas ce nonce => il est bloqué.
 */
final class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    private const NONCE_ATTRIBUTE = '_csp_nonce';
    private const CDN = 'https://cdn.jsdelivr.net';

    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'onKernelResponse'];
    }

    /** Fonction Twig csp_nonce() : à mettre sur chaque <script> inline. */
    #[AsTwigFunction('csp_nonce')]
    public function getNonce(): string
    {
        $request = $this->requestStack->getMainRequest() ?? new Request();
        if (!$request->attributes->has(self::NONCE_ATTRIBUTE)) {
            $request->attributes->set(self::NONCE_ATTRIBUTE, bin2hex(random_bytes(16)));
        }

        return $request->attributes->get(self::NONCE_ATTRIBUTE);
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $nonce = $this->getNonce();
        $headers = $event->getResponse()->headers;

        $headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-$nonce' ".self::CDN,
            "style-src 'self' 'unsafe-inline' ".self::CDN,
            "font-src 'self' ".self::CDN,
            "img-src 'self' data: https://images.unsplash.com",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));
        $headers->set('X-Content-Type-Options', 'nosniff');      // pas de "devinette" du type MIME
        $headers->set('X-Frame-Options', 'DENY');                // anti clickjacking (anciens navigateurs)
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $headers->remove('X-Powered-By');
        if (!headers_sent()) {
            header_remove('X-Powered-By'); // ajouté directement par PHP (expose_php)
        }
    }
}
