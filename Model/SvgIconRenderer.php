<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model;

use Hryvinskyi\Icons\Api\IconSetPoolInterface;
use Hryvinskyi\Icons\Api\SvgIconRendererInterface;
use Magento\Framework\Escaper;

/**
 * Prints a glyph as inline SVG, in the order: class, namespace, view box, the set's attributes, then the attributes
 * that make it decorative or an image
 */
class SvgIconRenderer implements SvgIconRendererInterface
{
    /**
     * @param IconSetPoolInterface $sets
     * @param Escaper $escaper Escapes every attribute value; the values print inside double quotes, so only the HTML
     *     special characters are written as references, and path data keeps its size
     */
    public function __construct(
        private readonly IconSetPoolInterface $sets,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * @inheritDoc
     */
    public function render(string $setCode, string $name, string $class = '', string $label = ''): string
    {
        $set = $this->sets->get($setCode);
        if (!$set->hasGlyph($name)) {
            return '';
        }
        $attributes = $class === '' ? [] : ['class' => $class];
        $attributes += ['xmlns' => 'http://www.w3.org/2000/svg', 'viewBox' => $set->getViewBox()];
        $attributes += $set->getAttributes();
        $attributes += $label === ''
            ? ['aria-hidden' => 'true', 'focusable' => 'false']
            : ['role' => 'img', 'aria-label' => $label, 'focusable' => 'false'];
        $printed = '';
        foreach ($attributes as $attribute => $value) {
            $printed .= sprintf(' %s="%s"', $attribute, $this->escaper->escapeHtmlAttr($value, false));
        }
        $paths = '';
        foreach ($set->getPaths($name) as $path) {
            $paths .= sprintf('<path d="%s"/>', $this->escaper->escapeHtmlAttr($path, false));
        }

        return '<svg' . $printed . '>' . $paths . '</svg>';
    }
}
