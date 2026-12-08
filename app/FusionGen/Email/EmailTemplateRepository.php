<?php

namespace FusionGen\Email;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Resolves a declared CMS email template without accepting a filesystem path. */
final class EmailTemplateRepository
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function templateName(int $id): string
    {
        $row = $this->database->table('email_templates')
            ->select('template_name')
            ->where('id', $id)
            ->limit(1)
            ->get()
            ->getRowArray();
        $template = is_array($row) ? $row['template_name'] ?? null : null;
        if (!is_string($template) || !preg_match('/^[a-z][a-z0-9_-]*\.tpl$/', $template)) {
            throw new RuntimeException('Email template is unavailable.');
        }

        return $template;
    }

    public function templateId(string $template): ?int
    {
        if (!preg_match('/^[a-z][a-z0-9_-]*\.tpl$/', $template)) {
            return null;
        }

        $row = $this->database->table('email_templates')
            ->select('*')
            ->where('template_name', $template)
            ->limit(1)
            ->get()
            ->getRowArray();
        $id = is_array($row) ? (int) ($row['id'] ?? 0) : 0;

        return $id > 0 ? $id : null;
    }
}
