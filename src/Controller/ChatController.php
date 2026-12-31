<?php declare(strict_types=1);

namespace Blokbay\Payment\Controller;

use Blokbay\Payment\Service\ChatService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Settings of the optional chat button in the administration (plugin configuration, component blokbay-chat-panel).
 */
#[Route(defaults: ['_routeScope' => ['api']])]
class ChatController
{
    public function __construct(private readonly ChatService $chat)
    {
    }

    #[Route(path: '/api/_action/blokbay/chat', name: 'api.action.blokbay.chat.panel', defaults: ['_acl' => ['system_config:read']], methods: ['GET'])]
    public function panel(Request $request): JsonResponse
    {
        return new JsonResponse(['html' => $this->chat->panel((string) $request->query->get('lang', 'en'), (string) $request->query->get('save', 'Save'))]);
    }

    #[Route(path: '/api/_action/blokbay/chat', name: 'api.action.blokbay.chat.save', defaults: ['_acl' => ['system_config:update']], methods: ['POST'])]
    public function save(Request $request): JsonResponse
    {
        $lang = (string) $request->request->get('lang', 'en');
        $error = $this->chat->save($request->request->all('chat'), $lang);

        return new JsonResponse(['html' => $this->chat->panel(
            $lang,
            (string) $request->request->get('save', 'Save'),
            $error === '' ? (string) $request->request->get('done', '') : '',
            $error
        )]);
    }
}
