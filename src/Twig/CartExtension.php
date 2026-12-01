<?php

namespace App\Twig;

use App\Service\CartService;
use Twig\Attribute\AsTwigFunction;

/** Fonction Twig cart_count() : nombre d'articles affiché dans la navbar. */
final class CartExtension
{
    public function __construct(private readonly CartService $cart)
    {
    }

    #[AsTwigFunction('cart_count')]
    public function count(): int
    {
        return $this->cart->count();
    }
}
