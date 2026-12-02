<?php declare(strict_types=1);

namespace Blokbay\Payment\Controller;

use Blokbay\Payment\Service\ConnectService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * One-click connection in the administration (plugin configuration, component blokbay-connect-panel):
 * panel, start of "Connect with Blokbay", wallet-only start and the return from Blokbay.
 */
#[Route(defaults: ['_routeScope' => ['api']])]
class ConnectController
{
    public function __construct(private readonly ConnectService $connect)
    {
    }

    #[Route(path: '/api/_action/blokbay/connect/panel', name: 'api.action.blokbay.connect.panel', defaults: ['_acl' => ['system_config:read']], methods: ['GET'])]
    public function panel(Request $request): JsonResponse
    {
        return new JsonResponse(['html' => $this->connect->html(
            $request->getHttpHost(),
            (string) $request->query->get('lang', 'en'),
            (string) $request->query->get('email', ''),
            (string) $request->query->get('result', '')
        )]);
    }

    #[Route(path: '/api/_action/blokbay/connect/start', name: 'api.action.blokbay.connect.start', defaults: ['_acl' => ['system_config:update']], methods: ['POST'])]
    public function start(Request $request): JsonResponse
    {
        return new JsonResponse(['url' => $this->connect->start(self::site($request), (string) $request->request->get('lang', 'en'))]);
    }

    #[Route(path: '/api/_action/blokbay/connect/express', name: 'api.action.blokbay.connect.express', defaults: ['_acl' => ['system_config:update']], methods: ['POST'])]
    public function express(Request $request): JsonResponse
    {
        return new JsonResponse(['result' => $this->connect->express(
            self::site($request),
            (string) $request->request->get('email', ''),
            (string) $request->request->get('wallet', ''),
            (string) $request->request->get('lang', 'en')
        )]);
    }

    /** Return from Blokbay (no login: the random state saved when the administration started the request is checked). */
    #[Route(path: '/api/_action/blokbay/connect/return', name: 'api.action.blokbay.connect.return', defaults: ['auth_required' => false], methods: ['GET'])]
    public function back(Request $request): Response
    {
        [$result, $site] = $this->connect->finish(
            (string) $request->query->get('state', ''),
            (string) $request->query->get('code', ''),
            (string) $request->query->get('error', '')
        );
        $site = $site !== '' ? $site : self::site($request);

        return new RedirectResponse($site . '/admin#/sw/extension/config/BlokbayPayment?blokbay_connect=' . rawurlencode($result));
    }

    private static function site(Request $request): string
    {
        return rtrim($request->getSchemeAndHttpHost() . $request->getBasePath(), '/');
    }
}
