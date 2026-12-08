<?php

namespace FusionGen\Installation;

use RuntimeException;

/** Splits the fixed CMS schema safely without treating quoted semicolons as delimiters. */
final class SqlStatementReader
{
    /** @return list<string> */
    public function fromFile(string $path): array
    {
        $source = file_get_contents($path);
        if ($source === false) {
            throw new RuntimeException('CMS schema file cannot be read.');
        }

        return $this->fromString($source);
    }

    /** @return list<string> */
    public function fromString(string $source): array
    {
        $statements = [];
        $buffer = '';
        $state = 'normal';
        $length = strlen($source);

        for ($index = 0; $index < $length; $index++) {
            $character = $source[$index];
            $next = $index + 1 < $length ? $source[$index + 1] : '';

            if ($state === 'line-comment') {
                if ($character === "\n") {
                    $state = 'normal';
                    $buffer .= "\n";
                }
                continue;
            }
            if ($state === 'block-comment') {
                if ($character === '*' && $next === '/') {
                    $state = 'normal';
                    $index++;
                }
                continue;
            }
            if ($state !== 'normal') {
                $buffer .= $character;
                if ($character === '\\' && ($state === 'single' || $state === 'double') && $next !== '') {
                    $buffer .= $next;
                    $index++;
                    continue;
                }
                $quote = $state === 'single' ? "'" : ($state === 'double' ? '"' : '`');
                if ($character === $quote) {
                    if ($next === $quote && $state !== 'backtick') {
                        $buffer .= $next;
                        $index++;
                    } else {
                        $state = 'normal';
                    }
                }
                continue;
            }

            if ($character === '#' || ($character === '-' && $next === '-' && ($index + 2 >= $length || ctype_space($source[$index + 2])))) {
                $state = 'line-comment';
                if ($character === '-') {
                    $index++;
                }
                continue;
            }
            if ($character === '/' && $next === '*') {
                $state = 'block-comment';
                $index++;
                continue;
            }
            if ($character === "'" || $character === '"' || $character === '`') {
                $state = $character === "'" ? 'single' : ($character === '"' ? 'double' : 'backtick');
                $buffer .= $character;
                continue;
            }
            if ($character === ';') {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
                continue;
            }
            $buffer .= $character;
        }

        $statement = trim($buffer);
        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }
}
