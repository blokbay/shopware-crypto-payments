<?php declare(strict_types=1);

namespace Blokbay\Payment\Service;

use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * One-click connection to Blokbay: "Connect with Blokbay", wallet-only start and status panel (global configuration).
 *
 * Talks to Blokbay through BlokbayConnect (copy of plugins/php-shared). The pending request, the connected account, the last
 * signed event, the coins and the server switch are kept in the system configuration under BlokbayPayment.connect.*.
 */
class ConnectService
{
    public const PLATFORM = 'shopware';
    private const CONFIG = 'BlokbayPayment.config.';
    private const CONNECT = 'BlokbayPayment.connect.';

    public function __construct(private readonly SystemConfigService $config)
    {
    }

    public function core(string $lang): BlokbayConnect
    {
        return new BlokbayConnect($this->config->getString(self::CONFIG . 'apiBase'), $lang);
    }

    /** Return address of flow A (Blokbay appends code and state). */
    public static function returnUrl(string $site): string
    {
        return $site . '/api/_action/blokbay/connect/return';
    }

    public static function webhookUrl(string $site): string
    {
        return $site . '/api/_action/blokbay/webhook';
    }

    /** Starts flow A for the shop at $site; returns the Blokbay connect address. */
    public function start(string $site, string $lang): string
    {
        $core = $this->core($lang);
        $state = BlokbayConnect::newState() + ['site' => $site, 'lang' => $lang];
        $this->config->set(self::CONNECT . 'state', (string) json_encode($state));

        return $core->connectUrl([
            'site' => $site,
            'return' => self::returnUrl($site),
            'webhook' => self::webhookUrl($site),
            'platform' => self::PLATFORM,
            'state' => $state['state'],
            'verifier' => $state['verifier'],
        ]);
    }

    /**
     * Return of flow A (public address: the random state is the proof that the request was started from the administration).
     *
     * @return array{0: string, 1: string} result code and site
     */
    public function finish(string $state, string $code, string $error): array
    {
        $saved = json_decode($this->config->getString(self::CONNECT . 'state'), true);
        $this->config->delete(self::CONNECT . 'state');
        $site = \is_array($saved) && \is_string($saved['site'] ?? null) ? $saved['site'] : '';
        $check = BlokbayConnect::checkReturn(\is_array($saved) ? $saved : null, $state, $code, $error);
        if ($check !== 'ok' || !\is_array($saved)) {
            return [$check, $site];
        }
        $res = $this->core(\is_string($saved['lang'] ?? null) ? $saved['lang'] : 'en')->token($code, (string) $saved['verifier']);
        if (empty($res['secret_key'])) {
            return ['failed', $site];
        }
        $this->saveKeys($res, 'connect');

        return ['connected', $site];
    }

    /** Flow B: result code activated or an error code of BlokbayConnect::express(). */
    public function express(string $site, string $email, string $wallet, string $lang): string
    {
        $res = $this->core($lang)->express([
            'site' => $site,
            'email' => $email,
            'wallet' => $wallet,
            'platform' => self::PLATFORM,
            'webhook' => self::webhookUrl($site),
        ]);
        if (empty($res['secret_key'])) {
            return \is_string($res['error'] ?? null) ? $res['error'] : 'failed';
        }
        $this->saveKeys($res, 'express');

        return 'activated';
    }

    public function webhookSeen(): void
    {
        $this->config->set(self::CONNECT . 'webhookSeen', time());
    }

    /** @return list<string> */
    public function coins(): array
    {
        $coins = json_decode($this->config->getString(self::CONNECT . 'coins'), true);

        return \is_array($coins) ? array_values(array_filter($coins, 'is_string')) : [];
    }

    /** Status panel and "Connect with Blokbay" box; the buttons point to #blokbay-start (handled by the administration). */
    public function html(string $siteHost, string $lang, string $email, string $result): string
    {
        $core = $this->core($lang);
        $status = $this->serverStatus($core);
        $sk = $this->config->getString(self::CONFIG . 'secretKey');
        $html = '';
        if ($sk !== '') {
            $acc = $core->account($sk);
            if ((int) ($acc['_code'] ?? 0) === 200) {
                $this->config->set(self::CONNECT . 'coins', (string) json_encode(BlokbayConnect::coins($acc)));
            }
            $again = !empty($status['connect']) ? '#blokbay-start' : $core->base() . '/dashboard/gateway#keys';
            $html .= $core->statusPanel($acc, $this->config->getInt(self::CONNECT . 'webhookSeen'), $siteHost, $again);
        }
        $info = json_decode($this->config->getString(self::CONNECT . 'connected'), true);

        return $html . $core->box($sk !== '', \is_array($info) && \is_string($info['email'] ?? null) ? $info['email'] : '', $status, '#blokbay-start', [
            'action' => '#blokbay-express',
            'fields' => '',
            'email' => $email,
        ], preg_match('/^[a-z_]{1,20}$/', $result) ? $result : '');
    }

    /** @return array<string, mixed> */
    private function serverStatus(BlokbayConnect $core): array
    {
        $cached = json_decode($this->config->getString(self::CONNECT . 'status'), true);
        if (\is_array($cached) && ($cached['base'] ?? null) === $core->base()
            && (int) ($cached['t'] ?? 0) > time() - (!empty($cached['connect']) ? 21600 : 900)) {
            return $cached;
        }
        $status = $core->status() + ['base' => $core->base(), 't' => time()];
        $this->config->set(self::CONNECT . 'status', (string) json_encode($status));

        return $status;
    }

    /** @param array<string, string> $keys */
    private function saveKeys(array $keys, string $via): void
    {
        $this->config->set(self::CONFIG . 'secretKey', $keys['secret_key']);
        $this->config->set(self::CONFIG . 'publicKey', $keys['public_key']);
        $this->config->set(self::CONFIG . 'webhookSecret', $keys['webhook_secret']);
        $this->config->set(self::CONNECT . 'connected', (string) json_encode(['email' => $keys['email'], 'via' => $via, 'time' => time()]));
        $this->config->delete(self::CONNECT . 'webhookSeen');
    }
}
