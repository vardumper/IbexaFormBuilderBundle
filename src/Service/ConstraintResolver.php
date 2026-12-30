<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Service;

use ReflectionMethod;
use ReflectionParameter;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints;

/**
 * Returns serialisable constraint definitions (instantiated by ContentFormFactory) from HTML attributes and optional JSON field.
 *
 * @phpstan-type ConstraintDef array{class: class-string, options: array<string, mixed>}
 */
final class ConstraintResolver
{
    /** @var array<string, class-string> Allowlist of short-names accepted in the JSON constraints field. */
    private const ALLOWED = [
        // presence
        'NotBlank' => Constraints\NotBlank::class,
        'IsNull' => Constraints\IsNull::class,
        'IsTrue' => Constraints\IsTrue::class,
        'IsFalse' => Constraints\IsFalse::class,
        // string format
        'Email' => Constraints\Email::class,
        'Url' => Constraints\Url::class,
        'Ip' => Constraints\Ip::class,
        'Regex' => Constraints\Regex::class,
        'Length' => Constraints\Length::class,
        'Uuid' => Constraints\Uuid::class,
        'Hostname' => Constraints\Hostname::class,
        // numeric ranges
        'Range' => Constraints\Range::class,
        'GreaterThan' => Constraints\GreaterThan::class,
        'GreaterThanOrEqual' => Constraints\GreaterThanOrEqual::class,
        'LessThan' => Constraints\LessThan::class,
        'LessThanOrEqual' => Constraints\LessThanOrEqual::class,
        'Positive' => Constraints\Positive::class,
        'PositiveOrZero' => Constraints\PositiveOrZero::class,
        'Negative' => Constraints\Negative::class,
        'NegativeOrZero' => Constraints\NegativeOrZero::class,
        // date / time
        'Date' => Constraints\Date::class,
        'Time' => Constraints\Time::class,
        'DateTime' => Constraints\DateTime::class,
        // financial
        'Iban' => Constraints\Iban::class,
        'Luhn' => Constraints\Luhn::class,
        'CardScheme' => Constraints\CardScheme::class,
    ];

    /** @return list<ConstraintDef> */
    public function resolve(array $fieldValues): array
    {
        $n = $this->normalize($fieldValues);

        return \array_values(\array_merge(
            $this->autoConstraints($n),
            $this->manualConstraints((string) ($n['constraints'] ?? '')),
        ));
    }

    /** @return list<ConstraintDef> */
    private function autoConstraints(array $v): array
    {
        $c = [];
        $type = (string) ($v['type'] ?? '');

        match ($type) { /** Auto-constraint from input type */
            /** No explicit mode: HTML5 validation is the default in every supported Symfony version
             * (string mode names only exist since 7.3, int constants were removed in 8.0). */
            'email' => $c[] = ['class' => Constraints\Email::class,    'options' => []],
            'url' => $c[] = ['class' => Constraints\Url::class,      'options' => []],
            'date' => $c[] = ['class' => Constraints\Date::class,     'options' => []],
            'time' => $c[] = ['class' => Constraints\Time::class,     'options' => []],
            'datetime-local' => $c[] = ['class' => Constraints\DateTime::class, 'options' => ['format' => 'Y-m-d\TH:i']],
            default => null,
        };

        $minLen = isset($v['minlength']) && $v['minlength'] !== '' ? (int) $v['minlength'] : null; /** minlength / maxlength → Length */
        $maxLen = isset($v['maxlength']) && $v['maxlength'] !== '' ? (int) $v['maxlength'] : null;
        // Cross-field consistency (issue #18): length bounds only apply
        // to text-like inputs; drop them for date/number/checkbox/… even
        // when stale stored values carry them.
        $textLike = $type === '' || \in_array($type, ['text', 'email', 'url', 'tel', 'search', 'password'], true);
        if ($textLike && ($minLen !== null || $maxLen !== null)) {
            $opts = [];
            if ($minLen !== null) {
                $opts['min'] = $minLen;
            }
            if ($maxLen !== null) {
                $opts['max'] = $maxLen;
            }
            $c[] = ['class' => Constraints\Length::class, 'options' => $opts];
        }

        if (\in_array($type, ['number', 'range'], true)) { /** min / max → Range */
            $min = isset($v['min']) && $v['min'] !== '' ? (float) $v['min'] : null;
            $max = isset($v['max']) && $v['max'] !== '' ? (float) $v['max'] : null;
            if ($min !== null || $max !== null) {
                $opts = [];
                if ($min !== null) {
                    $opts['min'] = $min;
                }
                if ($max !== null) {
                    $opts['max'] = $max;
                }
                $c[] = ['class' => Constraints\Range::class, 'options' => $opts];
            }
        }

        $pattern = (string) ($v['pattern'] ?? ''); /** pattern → Regex */
        if ($textLike && $pattern !== '') {
            if (!\str_starts_with($pattern, '/')) {
                $pattern = '/' . \addcslashes($pattern, '/') . '/';
            }
            $c[] = ['class' => Constraints\Regex::class, 'options' => ['pattern' => $pattern]];
        }

        if (!empty($v['required'])) { /** required → NotBlank */
            $c[] = ['class' => Constraints\NotBlank::class, 'options' => []];
        }

        return $c;
    }

    /** @return list<ConstraintDef> */
    private function manualConstraints(string $json): array
    {
        if (\trim($json) === '') {
            return [];
        }

        try {
            $decoded = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        if (!\is_array($decoded)) {
            return [];
        }

        $constraints = [];
        foreach ($decoded as $def) {
            if (!\is_array($def) || !isset($def['type']) || !\is_string($def['type'])) {
                continue;
            }

            $shortName = $def['type'];
            if (!isset(self::ALLOWED[$shortName])) {
                continue; /** Silently ignore unknown / disallowed constraints. */
            }

            $options = $def;
            unset($options['type']);

            $constraints[] = ['class' => self::ALLOWED[$shortName], 'options' => $options];
        }

        return $constraints;
    }

    /** @return array<string, mixed> */
    private function normalize(array $fieldValues): array
    {
        $result = [];
        foreach ($fieldValues as $key => $value) {
            $normalizedKey = \str_starts_with($key, 'form_builder_') ? \substr($key, 13) : $key;
            $result[$normalizedKey] = $value;
        }

        return $result;
    }

    /** @param ConstraintDef $def */
    public static function instantiate(array $def): Constraint
    {
        $class = $def['class'];
        $options = $def['options'];

        if ($options === []) {
            return new $class();
        }

        $parameters = (new ReflectionMethod($class, '__construct'))->getParameters();
        $firstParameter = $parameters[0] ?? null;

        /**
         * Symfony <= 7.2: the options array is the first constructor argument — an UNTYPED
         * "$options" parameter. Since 7.3 the first parameter is either a nullable
         * "?array $options" (deprecated in 7.3, throwing in 8.1) or a real named option,
         * so only the untyped signature marks the legacy style.
         */
        if ($firstParameter !== null
            && 'options' === $firstParameter->getName()
            && $firstParameter->getType() === null
        ) {
            return new $class($options);
        }

        /**
         * Symfony >= 7.3: options are named constructor arguments. Unknown keys are
         * dropped, matching the lenient behaviour of the options-array form.
         */
        $parameterNames = \array_map(static fn (ReflectionParameter $p): string => $p->getName(), $parameters);
        $validOptions = \array_intersect_key($options, \array_flip($parameterNames));

        return new $class(...$validOptions);
    }
}
