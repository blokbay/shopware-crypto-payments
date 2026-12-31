<?php declare(strict_types=1);

namespace Blokbay\Payment\Subscriber;

use Blokbay\Payment\Service\ChatService;
use Shopware\Storefront\Event\StorefrontRenderEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Optional chat button of the storefront: a plain link, never on the cart, checkout and order payment pages.
 */
class ChatButtonSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly ChatService $chat)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [StorefrontRenderEvent::class => 'onRender'];
    }

    public function onRender(StorefrontRenderEvent $event): void
    {
        $request = $event->getRequest();
        if (preg_match('/checkout|cart|edit-order|payment|blokbay/i', (string) $request->attributes->get('_route'))) {
            return;
        }
        $html = $this->chat->floating($request->getLocale());
        if ($html !== '') {
            $event->setParameter('blokbayChatButton', $html);
        }
    }
}
