<?php

declare(strict_types=1);

namespace FusionGen\Email;

/** Reduces untrusted SMTP replies to fixed labels and numeric response codes. */
final class MailTransportDiagnostics
{
    public static function summarize(string $transcript): string
    {
        // Never return any original line: replies may echo credentials, recipients
        // or reset links, even when CI4 headers/subject/body have been excluded.
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<pre>', '</pre>'], "\n", substr($transcript, 0, 65_536))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        preg_match_all('/\b([2345][0-9]{2})(?=[ -]|$)/m', $text, $matches);
        $codes = array_values(array_unique(array_filter($matches[1], static fn ($code) => in_array((int) $code, [
            211, 214, 220, 221, 235, 250, 251, 252, 334, 354, 421, 432, 450, 451,
            452, 454, 455, 500, 501, 502, 503, 504, 521, 523, 530, 534, 535, 538,
            550, 551, 552, 553, 554, 555,
        ], true))));
        preg_match_all('/(?:^|\n)\s*(hello|starttls|from|to|data|reset|quit):/i', $text, $stages);
        $stage = $stages[1] === [] ? 'unknown' : strtolower(end($stages[1]));
        $category = match (true) {
            array_intersect(['530', '534', '535', '538'], $codes) !== []
                || preg_match('/auth(?:entication)?[^\r\n]{0,40}(?:fail|reject|invalid)/i', $text) === 1 => 'authentication',
            in_array($stage, ['from', 'to'], true) && array_intersect(['550', '551', '553'], $codes) !== [] => $stage === 'from' ? 'sender_rejected' : 'recipient_rejected',
            $stage === 'starttls' || preg_match('/certificate|crypto|SSL operation failed|TLS handshake/i', $text) === 1 => 'encryption',
            preg_match('/socket|connect|timed? out|refused|resolve|hostname/i', $text) === 1 => 'connection',
            array_intersect(['421', '432', '450', '451', '452', '454'], $codes) !== [] => 'temporary_failure',
            default => 'transport',
        };

        return 'category=' . $category . '; stage=' . $stage . '; smtp_codes=' . ($codes === [] ? 'none' : implode(',', array_slice($codes, 0, 16)));
    }
}
