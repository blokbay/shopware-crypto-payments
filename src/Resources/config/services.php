<?php declare(strict_types=1);

use Blokbay\Payment\Controller\ChatController;
use Blokbay\Payment\Controller\ConnectController;
use Blokbay\Payment\Controller\WebhookController;
use Blokbay\Payment\Handler\BlokbayPaymentHandler;
use Blokbay\Payment\Service\ChatService;
use Blokbay\Payment\Service\ConnectService;
use Blokbay\Payment\Service\PaymentUpdater;
use Blokbay\Payment\Subscriber\ChatButtonSubscriber;
use Blokbay\Payment\Subscriber\CheckoutCoinsSubscriber;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(PaymentUpdater::class)
        ->args([
            service('order_transaction.repository'),
            service('Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionStateHandler'),
            service('Shopware\Core\System\SystemConfig\SystemConfigService'),
        ]);

    $services->set(BlokbayPaymentHandler::class)
        ->args([
            service('order_transaction.repository'),
            service('Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionStateHandler'),
            service(PaymentUpdater::class),
            service('logger'),
        ])
        ->tag('shopware.payment.method');

    $services->set(ConnectService::class)
        ->args([service('Shopware\Core\System\SystemConfig\SystemConfigService')]);

    $services->set(WebhookController::class)
        ->public()
        ->args([
            service(PaymentUpdater::class),
            service('sales_channel.repository'),
            service(ConnectService::class),
        ]);

    $services->set(ConnectController::class)
        ->public()
        ->args([service(ConnectService::class)]);

    $services->set(CheckoutCoinsSubscriber::class)
        ->args([service(ConnectService::class)])
        ->tag('kernel.event_subscriber');

    $services->set(ChatService::class)
        ->args([
            service('Shopware\Core\System\SystemConfig\SystemConfigService'),
            service('Shopware\Core\Framework\Adapter\Cache\CacheInvalidator'),
        ]);

    $services->set(ChatController::class)
        ->public()
        ->args([service(ChatService::class)]);

    // The storefront bundle is optional in Shopware (headless shops do not have it).
    if (class_exists('Shopware\Storefront\Event\StorefrontRenderEvent')) {
        $services->set(ChatButtonSubscriber::class)
            ->args([service(ChatService::class)])
            ->tag('kernel.event_subscriber');
    }
};
