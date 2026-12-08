<?php

namespace Modules\Donate\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use Modules\Admin\Services\AdminPageRenderer;
use InvalidArgumentException;
use Modules\Donate\Infrastructure\DonationPackageRepository;
use Modules\Donate\Infrastructure\DonationRepository;
use Psr\Log\LoggerInterface;
use Throwable;

final class DonateAdminController extends Controller
{
    private DonationRepository $donations;
    private DonationPackageRepository $packages;
    private IdentityService $identity;
    private AdminPageRenderer $renderer;
    private int $pageSize;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0');
        $this->donations = module_service('donate', 'donationRepository');
        $this->packages = module_service('donate', 'packages');
        $this->identity = service('identity');
        $this->renderer = module_service('admin', 'pageRenderer');
        /** @var array<string, mixed> $configuration */
        $configuration = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'Donation.php';
        $this->pageSize = max(10, min((int) ($configuration['admin_page_size'] ?? 25), 100));
    }

    public function index(): ResponseInterface|string
    {
        $input = [
            'q' => trim((string) $this->request->getGet('q')),
            'page' => (string) ($this->request->getGet('page') ?: '1'),
        ];
        if (!$this->validateData($input, [
            'q' => 'permit_empty|max_length[254]',
            'page' => 'required|is_natural_no_zero|max_length[8]',
        ])) {
            return $this->response->setStatusCode(422)->setBody((string) lang('Donate.invalidSearch'));
        }
        $page = (int) $input['page'];
        $offset = ($page - 1) * $this->pageSize;
        $count = $this->donations->administrationCount($input['q']);
        $rows = array_map(fn (array $row): array => $this->presentDonation($row), $this->donations->administration(
            $this->pageSize,
            $offset,
            $input['q'],
        ));

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'admin_index.tpl', [
            'donations' => $rows,
            'hasDonations' => $rows !== [],
            'search' => $input['q'],
            'searchUrl' => site_url('donate/admin'),
            'packagesUrl' => site_url('donate/admin/packages'),
            'previousUrl' => $page > 1
                ? $this->administrationUrl($input['q'], $page - 1)
                : '',
            'nextUrl' => $offset + count($rows) < $count
                ? $this->administrationUrl($input['q'], $page + 1)
                : '',
            'hasPrevious' => $page > 1,
            'hasNext' => $offset + count($rows) < $count,
            'message' => (string) service('session')->getFlashdata('donate_admin_message'),
            'error' => (string) service('session')->getFlashdata('donate_admin_error'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text([
                'adminTitle', 'packagesTitle', 'search', 'searchPlaceholder', 'date', 'account',
                'gateway', 'amount', 'points', 'orderId', 'transactionId', 'payerEmail', 'statusLabel',
                'actions', 'completeManually', 'confirmManualCompletion', 'noTransactions', 'previous', 'next',
            ]),
        ], title: (string) lang('Donate.adminTitle'), locale: $this->request->getLocale());
    }

    public function packages(): string
    {
        $packages = array_map(static fn ($package): array => [
            'id' => $package->id,
            'price' => $package->decimalAmount(),
            'points' => $package->points,
            'editUrl' => site_url('donate/admin/packages/' . $package->id . '/edit'),
            'deleteUrl' => site_url('donate/admin/packages/' . $package->id . '/delete'),
        ], $this->packages->all());

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'admin_packages.tpl', [
            'packages' => $packages,
            'hasPackages' => $packages !== [],
            'createUrl' => site_url('donate/admin/packages/new'),
            'transactionsUrl' => site_url('donate/admin'),
            'message' => (string) service('session')->getFlashdata('donate_admin_message'),
            'error' => (string) service('session')->getFlashdata('donate_admin_error'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text([
                'packagesTitle', 'transactionsTitle', 'price', 'points', 'actions', 'addPackage',
                'editPackage', 'delete', 'confirmDeletePackage', 'noPackages',
            ]),
        ], title: (string) lang('Donate.packagesTitle'), locale: $this->request->getLocale());
    }

    public function packageCreateForm(): string
    {
        return $this->packageForm();
    }

    public function packageEditForm(int $id): ResponseInterface|string
    {
        $package = $this->packages->find($id);
        if ($package === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->packageForm($package->id, $package->decimalAmount(), $package->points);
    }

    public function createPackage(): ResponseInterface
    {
        $input = $this->packageInput();
        if (!$this->validateData($input, $this->packageRules())) {
            return $this->packageFailure(
                implode(' ', $this->validator->getErrors()),
                site_url('donate/admin/packages/new'),
            );
        }
        try {
            $this->packages->create($input['price'], (int) $input['points']);
        } catch (InvalidArgumentException $exception) {
            return $this->packageFailure(
                (string) lang('Donate.invalidPackage'),
                site_url('donate/admin/packages/new'),
            );
        }
        service('session')->setFlashdata('donate_admin_message', (string) lang('Donate.packageCreated'));

        return $this->response->redirect(site_url('donate/admin/packages'));
    }

    public function updatePackage(int $id): ResponseInterface
    {
        $input = $this->packageInput();
        if ($id <= 0 || !$this->validateData($input, $this->packageRules())) {
            return $this->packageFailure(
                (string) lang('Donate.invalidPackage'),
                site_url('donate/admin/packages/' . $id . '/edit'),
            );
        }
        try {
            if (!$this->packages->update($id, $input['price'], (int) $input['points'])) {
                return $this->packageFailure(
                    (string) lang('Donate.packageNotFound'),
                    site_url('donate/admin/packages/' . $id . '/edit'),
                );
            }
        } catch (InvalidArgumentException) {
            return $this->packageFailure(
                (string) lang('Donate.invalidPackage'),
                site_url('donate/admin/packages/' . $id . '/edit'),
            );
        }
        service('session')->setFlashdata('donate_admin_message', (string) lang('Donate.packageUpdated'));

        return $this->response->redirect(site_url('donate/admin/packages'));
    }

    public function deletePackage(int $id): ResponseInterface
    {
        $input = ['confirm' => (string) $this->request->getPost('confirm')];
        if ($id <= 0 || !$this->validateData($input, ['confirm' => 'required|in_list[delete]'])) {
            return $this->packageFailure((string) lang('Donate.invalidDeletion'));
        }
        if (!$this->packages->delete($id)) {
            return $this->packageFailure((string) lang('Donate.packageNotFound'));
        }
        service('session')->setFlashdata('donate_admin_message', (string) lang('Donate.packageDeleted'));

        return $this->response->redirect(site_url('donate/admin/packages'));
    }

    public function complete(int $id): ResponseInterface
    {
        $input = ['confirm' => (string) $this->request->getPost('confirm')];
        $principal = $this->identity->current();
        if (
            $id <= 0
            || $principal === null
            || !$this->validateData($input, ['confirm' => 'required|in_list[complete]'])
        ) {
            return $this->transactionFailure((string) lang('Donate.invalidManualCompletion'));
        }
        try {
            if (!$this->donations->confirmManually($id, $principal->accountId)) {
                return $this->transactionFailure((string) lang('Donate.transactionNotFound'));
            }
        } catch (Throwable $exception) {
            log_message('error', 'Manual donation completion failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->transactionFailure((string) lang('Donate.manualCompletionFailed'));
        }
        service('session')->setFlashdata('donate_admin_message', (string) lang('Donate.transactionCompleted'));

        return $this->response->redirect(site_url('donate/admin'));
    }

    /** @return array<string, string> */
    private function packageInput(): array
    {
        return [
            'price' => trim((string) $this->request->getPost('price')),
            'points' => trim((string) $this->request->getPost('points')),
        ];
    }

    /** @return array<string, string> */
    private function packageRules(): array
    {
        return [
            'price' => 'required|max_length[11]|regex_match[/^(0|[1-9]\\d{0,7})(?:[.,]\\d{1,2})?$/]',
            'points' => 'required|is_natural_no_zero|less_than_equal_to[100000000]',
        ];
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function presentDonation(array $row): array
    {
        $status = in_array((string) ($row['status'] ?? ''), ['pending', 'confirmed', 'cancelled', 'failed'], true)
            ? (string) $row['status']
            : 'failed';

        return [
            'id' => (int) $row['id'],
            'date' => (string) $row['created_at'],
            'accountId' => (int) $row['account_id'],
            'gateway' => (string) $row['gateway'],
            'amount' => sprintf('%d.%02d', intdiv((int) $row['amount_minor'], 100), (int) $row['amount_minor'] % 100),
            'currency' => (string) $row['currency'],
            'points' => (int) $row['points'],
            'orderId' => (string) ($row['gateway_order_id'] ?? ''),
            'transactionId' => (string) ($row['gateway_transaction_id'] ?? ''),
            'payerEmail' => (string) ($row['payer_email'] ?? ''),
            'status' => $status,
            'statusText' => (string) lang('Donate.status.' . $status),
            'canComplete' => in_array($status, ['pending', 'failed'], true),
            'completeUrl' => site_url('donate/admin/transactions/' . $row['id'] . '/complete'),
        ];
    }

    private function packageFailure(
        string $message,
        ?string $redirect = null,
    ): ResponseInterface
    {
        service('session')->setFlashdata('donate_admin_error', $message);

        return $this->response->redirect($redirect ?? site_url('donate/admin/packages'));
    }

    private function packageForm(int $id = 0, string $price = '', int $points = 0): string
    {
        $isEditing = $id > 0;

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_package_form.tpl',
            [
                'isEditing' => $isEditing,
                'action' => $isEditing
                    ? site_url('donate/admin/packages/' . $id)
                    : site_url('donate/admin/packages'),
                'packagesUrl' => site_url('donate/admin/packages'),
                'price' => $price,
                'points' => $points > 0 ? (string) $points : '',
                'error' => (string) service('session')->getFlashdata('donate_admin_error'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->text([
                    'addPackage', 'editPackage', 'price', 'points', 'save', 'backToPackages',
                ]),
            ],
            title: (string) lang($isEditing ? 'Donate.editPackage' : 'Donate.addPackage'),
            locale: $this->request->getLocale(),
        );
    }

    private function transactionFailure(string $message): ResponseInterface
    {
        service('session')->setFlashdata('donate_admin_error', $message);

        return $this->response->redirect(site_url('donate/admin'));
    }

    private function administrationUrl(string $search, int $page): string
    {
        return site_url('donate/admin?' . http_build_query([
            'q' => $search,
            'page' => $page,
        ]));
    }

    /** @param list<string> $keys
     *  @return array<string, string>
     */
    private function text(array $keys): array
    {
        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Donate.' . $key), $keys),
        );
    }
}
