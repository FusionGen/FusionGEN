<?php

namespace FusionGen\Email;

use CodeIgniter\Database\BaseConnection;

/** Retains the existing CMS email_log audit trail without storing SMTP secrets. */
final class EmailLogRepository
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function record(EmailMessage $message): void
    {
        $this->database->table('email_log')->insert([
            'uid' => $message->accountId,
            'email' => $message->recipient,
            'subject' => $message->subject,
            'message' => $message->message,
            'timestamp' => (string) time(),
        ]);
    }
}
