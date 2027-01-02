<?php

defined('BASEPATH') or exit('No direct script access allowed');

//API Container
use PayPal\Rest\ApiContext;
use PayPal\Auth\OAuthTokenCredential;
use PayPal\Api\PaymentExecution;

//API Functions
use PayPal\Api\Item;
use PayPal\Api\Payer;
use PayPal\Api\Amount;
use PayPal\Api\Payment;
use PayPal\Api\Details;
use PayPal\Api\ItemList;
use PayPal\Api\Transaction;
use PayPal\Api\RedirectUrls;
use PayPal\Exception\PayPalConnectionException;

class Paypal_model extends CI_Model
{
    public function __construct()
    {
        $this->load->config("paypal");
        $this->load->model("donate_model");

        parent::__construct();
    }

    public function getApi()
    {
        $api = new ApiContext(
            new OAuthTokenCredential($this->config->item('paypal_userid'), $this->config->item('paypal_secretpass'))
        );

        $api->setConfig([
            'mode' => $this->config->item('paypal_mode'),
            'http.ConnectionTimeOut' => 30,
            'log.LogEnabled' => false,
            'log.FileName' => 'paypal_logs',
            'log.LogLevel' => 'FINE',
            'validation.level' => 'log'
        ]);

        return $api;
    }

    public function getSpecifyDonate($id)
    {
        $query = $this->db->select("*")
                                ->where("id", $id)
                                ->get("paypal_donate");

        if ($query && $query->num_rows() > 0) {
            $rows = $query->result_array();
            return $rows[0];
        }

        return false;
    }

    public function getDonations()
    {
        $query = $this->db->select("*")
                                ->get("paypal_donate");

        if ($query && $query->num_rows() > 0) {
            $rows = $query->result_array();
            return $rows;
        }

        return false;
    }

    public function setCanceled($token)
    {
        if (!is_string($token) || $token === '' || (int) $this->user->getId() <= 0) {
            return;
        }

        $this->db->query(
            'UPDATE paypal_logs SET status = 2 WHERE token = ? AND user_id = ? AND status = 0',
            [$token, (int) $this->user->getId()]
        );
    }

    public function getDonate($id)
    {
        $item = new Item();
        $payer = new Payer();
        $amount = new Amount();
        $details = new Details();
        $payment = new Payment();
        $itemList = new ItemList();
        $transaction = new Transaction();
        $redirectUrls = new RedirectUrls();

        // Use the same package snapshot for PayPal and the pending credit.
        $package = $this->getSpecifyDonate($id);
        if (!$package || (int) $package['points'] <= 0 || !is_numeric($package['price']) || $package['price'] <= 0) {
            return redirect(base_url('donate/error'));
        }

        $setTax = '0.00';
        $setPrice = $package['price'];
        $setTotal = ($setTax + $setPrice);

        //Payer
        $payer->setPaymentMethod('paypal');

        //item
        $item->setName($package['points'] . ' points')
        ->setCurrency($this->config->item('donation_currency'))
        ->setQuantity(1)
        ->setPrice($setPrice);

        //item list
        $itemList->setItems([$item]);

        //details
        $details->setShipping('0.00')
        ->setTax($setTax)
        ->setSubtotal($setPrice);

        $amount->setCurrency($this->config->item('donation_currency'))
        ->setTotal($setTotal)
        ->setDetails($details);

        //transaction
        $transaction->setAmount($amount)
        ->setItemList($itemList)
        ->setDescription('Purchase ' . $package['points'] . ' points for user ' . $this->user->getId() . '')
        ->setInvoiceNumber(uniqid());

        //payment
        $payment->setIntent('sale')
        ->setPayer($payer)
        ->setTransactions([$transaction]);

        //redirect urls
        $redirectUrls->setReturnUrl(base_url('donate/checkPaypal'))
        ->setCancelUrl(base_url('donate/canceled'));

        $payment->setIntent('sale')
        ->setPayer($payer)
        ->setRedirectUrls($redirectUrls)
        ->setTransactions([$transaction]);

        try {
            $payment->create($this->getApi());

            $hash = md5($payment->getId());

            $date = new DateTime($payment->create_time);

            $url_parts = parse_url($payment->links[1]->href,);

            parse_str($url_parts['query'], $query_parts);

            $token = $query_parts['token'];

            //prepare and execute
            $dataInsert = [
                'user_id' => $this->user->getId(),
                'payment_id' => $payment->getId(),
                'hash' => $hash,
                'total' => $payment->transactions[0]->amount->total,
                'points' => $package['points'],
                'create_time' => $date->getTimestamp(),
                'currency' => $this->config->item('donation_currency'),
                'error' => '',
                'status' => '0',
                'invoice_number' => '',
                'payer_email' => '',
                'token' => $token,
            ];

            if (!$this->db->insert('paypal_logs', $dataInsert)) {
                return redirect(base_url('donate/error'));
            }
        } catch (PayPalConnectionException $e) {
            log_message('error', $e);

            if (preg_match('[500|501|502|503|504|60000]', $e)) {
                $this->session->set_tempdata('paypal_error', 'PayPal is currently experiencing problems. Please try later', 10);
                redirect(base_url('donate/error'));
            }
            else
            {
                die($e);
            }
        }

        foreach ($payment->getLinks() as $key => $link) {
            if ($link->getRel() == 'approval_url') {
                $redirectUrl = $link->getHref();
            }
        }
            redirect($redirectUrl);
           
    }

    protected function fetchPayment(string $paymentId, $api)
    {
        return Payment::get($paymentId, $api);
    }

    public function check()
    {
        $paymentId = $this->input->get('paymentId');
        $payerId = $this->input->get('PayerID');
        $accountId = (int) $this->user->getId();
        if ($accountId <= 0 || !is_string($paymentId) || !is_string($payerId)
            || !preg_match('/^[A-Za-z0-9_-]{1,255}$/D', $paymentId)
            || !preg_match('/^[A-Za-z0-9_-]{1,255}$/D', $payerId)) {
            return redirect(base_url('donate/error'));
        }

        try {
            $log = $this->donate_model->getPayPalLogByPaymentId($paymentId);
            if (!$log || $log['payment_id'] !== $paymentId || (int) $log['user_id'] !== $accountId
                || (string) $log['status'] !== '0' || (int) $log['points'] <= 0) {
                return redirect(base_url('donate/error'));
            }

            $api = $this->getApi();
            $payment = $this->fetchPayment($paymentId, $api);
            $this->verifyPayment($payment, $log);
            // A previous capture may have succeeded before a local database failure.
            if ($payment->getState() === 'created') {
                $execution = new PaymentExecution();
                $execution->setPayerId($payerId);
                $payment = $payment->execute($execution, $api);
                $this->verifyPayment($payment, $log);
            }

            $transaction = $payment->getTransactions()[0];
            $resources = $transaction->getRelatedResources();
            $sale = count($resources ?? []) === 1 ? $resources[0]->getSale() : null;
            if ($payment->getState() !== 'approved' || !$sale || !$sale->getId()
                || $sale->getState() !== 'completed' || !$this->matchesAmount($sale->getAmount(), $log)) {
                throw new RuntimeException('PayPal sale is not complete or does not match the order.');
            }

            $credited = $this->donate_model->creditPayPal($log, [
                'payer_email' => (string) $payment->getPayer()?->getPayerInfo()?->getEmail(),
                'invoice_number' => (string) $transaction->getInvoiceNumber(),
                'transactions_code' => $sale->getId(),
            ]);
        } catch (Throwable $e) {
            // Never overwrite a concurrent success or store raw provider errors.
            log_message('error', 'PayPal confirmation failed for ' . $paymentId . ': ' . get_class($e));
            return redirect(base_url('donate/error'));
        }

        return redirect(base_url($credited ? 'donate/success' : 'donate'));
    }

    private function verifyPayment($payment, array $log): void
    {
        $transactions = $payment->getTransactions();
        if ($payment->getId() !== $log['payment_id'] || $payment->getIntent() !== 'sale'
            || count($transactions ?? []) !== 1 || !$this->matchesAmount($transactions[0]->getAmount(), $log)) {
            throw new RuntimeException('PayPal payment does not match the order.');
        }
    }

    private function matchesAmount($amount, array $log): bool
    {
        // Compare decimal strings exactly, allowing equivalent trailing zeroes.
        $normalize = static function ($value): string {
            if (!preg_match('/^[0-9]+(?:[.][0-9]+)?$/D', (string) $value)) {
                throw new RuntimeException('Invalid PayPal amount.');
            }
            [$whole, $fraction] = explode('.', (string) $value, 2) + [1 => ''];
            return (ltrim($whole, '0') ?: '0') . '.' . rtrim($fraction, '0');
        };
        $expected = $normalize($log['total']);
        return $amount && $amount->getCurrency() === $log['currency']
            && preg_match('/^[A-Z]{3}$/D', (string) $log['currency'])
            && $expected !== '0.'
            && $normalize($amount->getTotal()) === $expected;
    }
}
