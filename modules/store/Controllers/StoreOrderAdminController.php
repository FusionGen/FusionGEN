<?php

namespace Modules\Store\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Store\Infrastructure\StoreOrderRepository;
use Psr\Log\LoggerInterface;
use Throwable;

final class StoreOrderAdminController extends Controller
{
    private const PAGE_SIZE = 25;

    private StoreOrderRepository $orders;
    private IdentityService $identity;
    private AdminPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->orders = module_service('store', 'orders');
        $this->identity = service('identity');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): ResponseInterface|string
    {
        $input = [
            'q' => trim((string) $this->request->getGet('q')),
            'status' => (string) $this->request->getGet('status'),
            'page' => (string) ($this->request->getGet('page') ?: '1'),
        ];
        if (!$this->validateData($input, [
            'q' => 'permit_empty|max_length[32]',
            'status' => 'permit_empty|in_list[processing,delivered,failed,partial,refunded]',
            'page' => 'required|is_natural_no_zero|max_length[8]',
        ])) {
            return $this->response->setStatusCode(422)->setBody((string) lang('Store.invalidSearch'));
        }

        $page = (int) $input['page'];
        $offset = ($page - 1) * self::PAGE_SIZE;
        $count = $this->orders->administrationCount($input['q'], $input['status']);
        $orders = array_map($this->present(...), $this->orders->administration(
            self::PAGE_SIZE,
            $offset,
            $input['q'],
            $input['status'],
        ));

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'admin_orders.tpl', [
            'orders' => $orders,
            'hasOrders' => $orders !== [],
            'search' => $input['q'],
            'status' => $input['status'],
            'searchUrl' => site_url('store/admin/orders'),
            'itemsUrl' => site_url('store/admin/items'),
            'hasPrevious' => $page > 1,
            'hasNext' => $offset + count($orders) < $count,
            'previousUrl' => $this->url($input['q'], $input['status'], $page - 1),
            'nextUrl' => $this->url($input['q'], $input['status'], $page + 1),
            'message' => (string) service('session')->getFlashdata('store_admin_message'),
            'error' => (string) service('session')->getFlashdata('store_admin_error'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text([
                'adminOrders', 'adminItems', 'search', 'searchPlaceholder', 'allStatuses', 'processing',
                'delivered', 'failed', 'partial', 'refunded', 'order', 'date', 'account', 'cost', 'statusLabel',
                'contents', 'actions', 'refund', 'confirmRefund', 'noOrders', 'previous', 'next',
                'vp', 'dp', 'unknown', 'requestFailed',
            ]),
        ], title: (string) lang('Store.adminOrders'), locale: $this->request->getLocale());
    }

    public function refund(int $id): ResponseInterface
    {
        $principal = $this->identity->current();
        $confirm = (string) $this->request->getPost('confirm');
        if ($principal === null || !$this->validateData(['id' => (string) $id, 'confirm' => $confirm], [
            'id' => 'required|is_natural_no_zero',
            'confirm' => 'required|in_list[refund]',
        ])) {
            return $this->failure('invalidRequest');
        }
        try {
            if (!$this->orders->refund($id, $principal->accountId)) {
                return $this->failure('refundUnavailable');
            }
        } catch (Throwable $exception) {
            log_message('error', 'Store order {order} refund failed: {message}', [
                'order' => $id,
                'message' => $exception->getMessage(),
            ]);

            return $this->failure('refundFailed');
        }
        $message = (string) lang('Store.orderRefunded');
        $url = site_url('store/admin/orders');
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok' => true,
                'message' => $message,
                'redirect' => $url,
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }
        service('session')->setFlashdata('store_admin_message', $message);

        return $this->response->redirect($url);
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function present(array $row): array
    {
        $cart = json_decode((string) ($row['cart'] ?? ''), true);
        $lines = [];
        if (is_array($cart)) {
            foreach (array_slice($cart, 0, 100) as $line) {
                if (!is_array($line)) {
                    continue;
                }
                $lines[] = [
                    'name' => trim((string) ($line['name'] ?? lang('Store.unknown'))),
                    'character' => trim((string) ($line['character_name'] ?? '')),
                    'realm' => (int) ($line['realm_id'] ?? 0),
                ];
            }
        }

        return [
            'id' => (int) $row['id'],
            'account_id' => (int) $row['account_id'],
            'account_name' => trim((string) ($row['account_name'] ?? '')),
            'vp_cost' => max(0, (int) $row['vp_cost']),
            'dp_cost' => max(0, (int) $row['dp_cost']),
            'status' => (string) $row['status'],
            'created_at' => (string) $row['created_at'],
            'lines' => $lines,
            'failure' => trim((string) ($row['failure_reason'] ?? '')),
            'can_refund' => $row['status'] === 'failed',
            'refund_url' => site_url('store/admin/orders/' . $row['id'] . '/refund'),
        ];
    }

    private function url(string $search, string $status, int $page): string
    {
        return site_url('store/admin/orders') . '?' . http_build_query([
            'q' => $search,
            'status' => $status,
            'page' => max(1, $page),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private function failure(string $key): ResponseInterface
    {
        $message = (string) lang('Store.' . $key);
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok' => false,
                'message' => $message,
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }
        service('session')->setFlashdata('store_admin_error', $message);

        return $this->response->redirect(site_url('store/admin/orders'));
    }

    /** @param list<string> $keys
     *  @return array<string, string>
     */
    private function text(array $keys): array
    {
        return array_combine($keys, array_map(static fn (string $key): string => (string) lang('Store.' . $key), $keys));
    }
}
