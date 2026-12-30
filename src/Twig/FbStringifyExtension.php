<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Provides the fb_stringify() Twig filter for rendering submitted
 * form data in admin and email templates.
 *
 * Registered automatically via autoconfiguration (twig.extension tag).
 */
final class FbStringifyExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('fb_stringify', self::stringify(...)),
        ];
    }

    /**
     * Recursively flatten a submitted value to a display string.
     * Submission data can nest (multi-step / repeated / grouped
     * fields), and Twig's join() throws "Array to string conversion"
     * on nested arrays.
     */
    public static function stringify(mixed $value): string
    {
        if (\is_array($value)) {
            $parts = [];
            foreach ($value as $key => $item) {
                $rendered = self::stringify($item);
                $parts[] = \is_int($key) ? $rendered : $key . ': ' . $rendered;
            }

            return \implode(', ', $parts);
        }

        if (\is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return $value === null ? '' : (string) $value;
    }
}
