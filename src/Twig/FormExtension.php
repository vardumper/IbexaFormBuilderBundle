<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Twig;

use InvalidArgumentException;
use Symfony\Component\HttpKernel\Controller\ControllerReference;
use Symfony\Component\HttpKernel\Fragment\FragmentHandler;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;
use vardumper\IbexaFormBuilderBundle\Controller\FormController;

/**
 * Provides the render_form() Twig function — a compact alternative to
 *
 *     {{ render(controller('vardumper\IbexaFormBuilderBundle\Controller\FormController::renderForm', { ... })) }}
 *
 * The function delegates to the same inline fragment renderer that the
 * render() Twig function uses, so GET/POST handling, caching and events
 * behave exactly the same as when the controller is invoked directly.
 *
 * Registered automatically via autoconfiguration (twig.extension tag).
 */
final class FormExtension extends AbstractExtension
{
    public function __construct(private readonly FragmentHandler $fragmentHandler)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('render_form', $this->renderForm(...), ['is_safe' => ['html']]),
        ];
    }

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

    /**
     * Render a form.
     *
     * The single positional argument is treated as the route identifier:
     * numeric = contentId (with locationId fallback), non-numeric = formName.
     * Named arguments map one-to-one to FormController::renderForm() parameters.
     *
     * Examples:
     *   {{ render_form(54) }}
     *   {{ render_form('Search Form') }}
     *   {{ render_form(locationId: 56) }}
     *   {{ render_form(remoteContentId: 'search-form') }}
     *   {{ render_form(remoteLocationId: 'search-form') }}
     */
    public function renderForm(
        mixed $identifier = null,
        ?int $contentId = null,
        ?int $locationId = null,
        ?string $formName = null,
        ?string $remoteContentId = null,
        ?string $remoteLocationId = null,
    ): string {
        $parameters = \array_filter(
            [
                'identifier' => $identifier !== null ? (string) $identifier : null,
                'contentId' => $contentId,
                'locationId' => $locationId,
                'formName' => $formName,
                'remoteContentId' => $remoteContentId,
                'remoteLocationId' => $remoteLocationId,
            ],
            static fn (mixed $v): bool => $v !== null,
        );

        if ($parameters === []) {
            throw new InvalidArgumentException(
                'render_form() requires an identifier or one of: contentId, locationId, formName, remoteContentId, remoteLocationId.',
            );
        }

        return $this->fragmentHandler->render(
            new ControllerReference(FormController::class . '::renderForm', $parameters),
            'inline',
        );
    }
}
