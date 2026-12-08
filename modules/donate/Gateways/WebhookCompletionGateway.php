<?php

namespace Modules\Donate\Gateways;

/** Browser returns from this gateway never prove that payment completed. */
interface WebhookCompletionGateway extends PaymentGateway
{
}
