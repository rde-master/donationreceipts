<?php

declare(strict_types=1);

namespace OCA\DonationReceipts\Controller;

use OCA\DonationReceipts\AppInfo\Application;
use OCA\DonationReceipts\Mcp\McpServer;
use OCA\DonationReceipts\Mcp\McpTools;
use OCA\DonationReceipts\Service\AccessService;
use OCP\App\IAppManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\UserRateLimit;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * MCP endpoint (Streamable HTTP) for AI assistants, e.g. Claude Code:
 * POST /index.php/apps/donationreceipts/mcp with a Nextcloud app password
 * ("Authorization: Bearer <app password>" or Basic). Runs as that user,
 * so the group check of AccessMiddleware applies; switched off unless an
 * admin enables it.
 */
class McpController extends Controller {
    public function __construct(
        string $appName,
        IRequest $request,
        private McpTools $tools,
        private AccessService $access,
        private IAppManager $appManager,
        private IUserSession $userSession,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[UserRateLimit(limit: 600, period: 600)]
    public function handle(): Response {
        if (!$this->originAllowed()) {
            // DNS rebinding protection (MCP spec)
            return new JSONResponse(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32600, 'message' => 'Origin not allowed']], Http::STATUS_FORBIDDEN);
        }
        if (!$this->access->isMcpEnabled()) {
            return new JSONResponse(['jsonrpc' => '2.0', 'id' => null, 'error' => [
                'code' => -32600,
                'message' => 'Die MCP-Schnittstelle der App Spendenbescheinigungen ist ausgeschaltet (Nextcloud-Verwaltung → Spendenbescheinigungen).',
            ]], Http::STATUS_FORBIDDEN);
        }
        $server = new McpServer($this->tools, $this->appManager->getAppVersion(Application::APP_ID));
        $reply = $server->handle(
            (string)file_get_contents('php://input'),
            fn (string $name): string => (string)$this->request->getHeader($name),
            $this->userSession->getUser()?->getUID() ?? '',
        );
        if ($reply->body === null) {
            $response = new Response();
            $response->setStatus(Http::STATUS_ACCEPTED);
            return $response;
        }
        return new JSONResponse($reply->body, $reply->status);
    }

    /**
     * GET (stream) and DELETE (session end) are not offered: no SSE, no sessions.
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function notAllowed(): Response {
        $response = new Response();
        $response->setStatus(Http::STATUS_METHOD_NOT_ALLOWED);
        $response->addHeader('Allow', 'POST');
        return $response;
    }

    /** No Origin (non-browser clients) or the Nextcloud's own host. */
    private function originAllowed(): bool {
        $origin = $this->request->getHeader('Origin');
        if ($origin === '') {
            return true;
        }
        $host = parse_url($origin, PHP_URL_HOST);
        $own = strtolower(preg_replace('/:\d+$/', '', $this->request->getServerHost()) ?? '');
        return is_string($host) && strtolower(trim($host, '[]')) === trim($own, '[]');
    }
}
