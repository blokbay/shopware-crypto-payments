<?php declare(strict_types=1);

namespace Blokbay\Payment\Subscriber;

use Blokbay\Payment\Handler\BlokbayPaymentHandler;
use Blokbay\Payment\Service\BlokbayConnect;
use Blokbay\Payment\Service\ConnectService;
use Shopware\Core\Checkout\Payment\PaymentMethodEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * At checkout (storefront and Store API) the name and description of the Blokbay method list only the coins the account can
 * receive (saved by the status panel of the plugin configuration).
 */
class CheckoutCoinsSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly ConnectService $connect)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return ['sales_channel.payment_method.loaded' => 'onLoaded'];
    }

    public function onLoaded(EntityLoadedEvent $event): void
    {
        $coins = $this->connect->coins();
        if ($coins === []) {
            return;
        }
        $this->apply($event->getEntities(), $coins);
    }

    /**
     * @param iterable<mixed> $methods
     * @param list<string> $coins
     */
    public function apply(iterable $methods, array $coins): void
    {
        foreach ($methods as $method) {
            if (!$method instanceof PaymentMethodEntity || $method->getHandlerIdentifier() !== BlokbayPaymentHandler::class) {
                continue;
            }
            $translated = $method->getTranslated();
            foreach (['name', 'description'] as $field) {
                if (\is_string($translated[$field] ?? null)) {
                    $translated[$field] = BlokbayConnect::onlyMyCoins($translated[$field], $coins);
                }
            }
            $method->setTranslated($translated);
        }
    }
}
