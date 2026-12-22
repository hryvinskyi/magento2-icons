<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Fake;

use Magento\Framework\Escaper;

/**
 * Escapes attribute values as the platform's escaper does, without an object manager
 *
 * Asked to escape single quotes, the platform's escaper writes every character other than a letter, a digit, a comma,
 * a dot, a hyphen or an underscore as a character reference; asked not to, it escapes only the HTML special
 * characters. The fake does the same, so markup built with the wrong call shows it.
 */
class EscaperFake extends Escaper
{
    /**
     * @inheritDoc
     */
    public function escapeHtmlAttr($string, $escapeSingleQuote = true)
    {
        if (!$escapeSingleQuote) {
            return htmlspecialchars((string) $string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        }

        return (string) preg_replace_callback(
            '/[^a-zA-Z0-9,._-]/u',
            static fn (array $match): string => sprintf('&#x%X;', mb_ord($match[0], 'UTF-8')),
            (string) $string
        );
    }
}
