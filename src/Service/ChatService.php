<?php declare(strict_types=1);

namespace Blokbay\Payment\Service;

use Shopware\Core\Framework\Adapter\Cache\CacheInvalidator;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Settings of the optional chat button (Blokbay Chat), off by default and apart from the payment settings: one value for the
 * whole shop in the system configuration, BlokbayPayment.chat.settings.
 */
class ChatService
{
    private const KEY = 'BlokbayPayment.chat.settings';

    /** The administration removes borders and buttons of plain form fields and restyles the links that open in a new tab. */
    private const STYLE = '<style>.blokbay-chat-panel p{margin:0 0 12px}.blokbay-chat-panel .form-control{display:block;width:100%;padding:10px 14px;border:1px solid #c2c9d1;border-radius:4px;background:#fff}'
        . '.blokbay-chat-panel .btn{padding:10px 22px;border:0;border-radius:4px;background:#0870ff;color:#fff;font-weight:600;cursor:pointer}'
        . '.blokbay-chat-panel .alert{padding:10px 14px;margin:0 0 14px;border:1px solid #37d046;border-radius:4px}.blokbay-chat-panel .alert-danger{border-color:#de294c}'
        . '.blokbay-chat-panel a.blokbay-chat-button{display:inline-flex;text-decoration:none}.blokbay-chat-panel a.blokbay-chat-button--dark{color:#f1ece1}.blokbay-chat-panel a.blokbay-chat-button--light{color:#17130a}'
        . '.blokbay-chat-panel a.blokbay-chat-button::after{display:none}</style>';

    public function __construct(private readonly SystemConfigService $config, private readonly CacheInvalidator $cache)
    {
    }

    /** HTML of the button for the storefront, empty when it is off. */
    public function floating(string $lang): string
    {
        $saved = $this->config->getString(self::KEY);

        return $saved === '' ? '' : (new BlokbayChat($lang))->floating($saved);
    }

    /** Settings block of the plugin configuration. It sends no request to any other server. */
    public function panel(string $lang, string $save, string $done = '', string $error = ''): string
    {
        return self::STYLE . (new BlokbayChat($lang))->settings($this->config->getString(self::KEY), [
            'action' => '#blokbay-chat',
            'fields' => '',
            'save' => $save,
            'done' => $done,
            'error' => $error,
        ]);
    }

    /**
     * Saves what the merchant sent; a wrong nickname is refused and the previous one stays.
     *
     * @param array<string, mixed> $input
     *
     * @return string reason of the refusal, empty when everything was accepted
     */
    public function save(array $input, string $lang): string
    {
        [$settings, $error] = (new BlokbayChat($lang))->accept($input, $this->config->getString(self::KEY));
        $this->config->set(self::KEY, (string) json_encode($settings, \JSON_UNESCAPED_UNICODE));
        // Pages in the HTTP cache change right away: by default Shopware waits for its scheduled task.
        $this->cache->invalidate(['system.config-'], true);

        return (string) $error;
    }
}
