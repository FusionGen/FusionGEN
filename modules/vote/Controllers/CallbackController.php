<?php

namespace Modules\Vote\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Vote\Infrastructure\CallbackCreditResult;
use Modules\Vote\Infrastructure\CallbackRegistry;
use Modules\Vote\Infrastructure\VoteRepository;
use Psr\Log\LoggerInterface;

final class CallbackController extends Controller
{
    private CallbackRegistry $callbacks;
    private VoteRepository $votes;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void
    {
        parent::initController($request, $response, $logger);
        $this->response->setHeader('Cache-Control', 'no-store, max-age=0');
        $this->callbacks = module_service('vote', 'callbacks');
        $this->votes = module_service('vote', 'votes');
    }

    public function receive(string $slug, string $token): ResponseInterface
    {
        $provider = $this->callbacks->bySlug(strtolower($slug));
        if (
            $provider === null
            || !$this->callbacks->tokenMatches($provider, $token)
            || strtoupper($this->request->getMethod()) !== $provider->method
            || !$this->callbacks->sourceAllowed(
                $provider,
                $this->request->getIPAddress(),
            )
        ) {
            return $this->response->setStatusCode(403)->setBody('Rejected');
        }

        $value = $provider->accountSource === 'body'
            ? $this->request->getPost($provider->accountParameter)
            : $this->request->getGet($provider->accountParameter);
        $input = ['account_id' => is_scalar($value) ? (string) $value : ''];
        if (!$this->validateData($input, [
            'account_id' => 'required|is_natural_no_zero|max_length[10]|less_than_equal_to[4294967295]',
        ])) {
            return $this->response->setStatusCode(422)->setBody('Rejected');
        }

        $site = $this->votes->callbackSite($provider);
        if ($site === null) {
            return $this->response->setStatusCode(409)->setBody('Rejected');
        }

        $result = $this->votes->creditCallback($site, (int) $input['account_id']);
        if ($result === CallbackCreditResult::Rejected) {
            return $this->response->setStatusCode(409)->setBody('Rejected');
        }

        return $this->response->setBody('Accepted');
    }
}
