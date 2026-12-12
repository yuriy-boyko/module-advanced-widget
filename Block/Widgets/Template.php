<?php
declare(strict_types=1);

namespace MageOS\AdvancedWidget\Block\Widgets;

class Template extends \Magento\Framework\View\Element\Template implements \Magento\Widget\Block\BlockInterface
{
    /**
     * The tags stripTags() keeps by default
     */
    private const ALLOWED_TAGS = '<div><h1><h2><h3><h4><h5><h6><p><ul><ol><li><img><svg><br><hr><span><strong>'
        . '<em><i><b><s><mark><sup><del>';

    /**
     * CSS classes from expressions and their conditions, separated by spaces
     *
     * @param array<int|string,mixed> $expressions class names, or expressions mapped to their condition
     * @param array<int|string,mixed> $params
     * @return string|null
     */
    public function resolveExpression(array $expressions, array $params): ?string
    {
        $output = [];

        foreach ($expressions as $expression => $condition) {
            if (is_string($expression)) {
                if ($condition) {
                    $params["0"] = $condition;
                }
                $expression = $this->evaluateExpression($expression, $params);
                if ($expression) {
                    $output[] = $expression;
                }
            } else {
                if ($expression = $this->evaluateExpression(
                    $condition,
                    $params
                )) {
                    $output[] = $expression;
                }
            }
        }

        return $output ? join(' ', $output) : null;
    }

    /**
     * Parse expression string.
     *
     * @param string $expression
     *
     * @return array{0: string, 1: array<int, array<int, string>>, 2: string[]}
     */
    protected function parseExpression($expression): array
    {
        static $expressions;

        if (isset($expressions[$expression])) {
            return $expressions[$expression];
        }

        $optionals = [];

        // match all optionals
        $output = preg_replace_callback(
            '/\[((?:[^\[\]]+|(?R))*)\]/',
            function ($matches) use (&$optionals) {
                return '%' . array_push($optionals, $matches[1]) . '$s';
            },
            $expression,
        ) ?? '';

        // match all parameters
        preg_match_all(
            '/\{\s*(@?)(!?)(\w+)\s*(?::\s*([^{}]*(?:\{(?-1)\}[^{}]*)*))?\}/',
            $output,
            $parameters,
            PREG_SET_ORDER,
        );

        return $expressions[$expression] = [$output, $parameters, $optionals];
    }

    /**
     * Evaluate expression string.
     *
     * @param string $expression
     * @param array<int|string,mixed> $params
     *
     * @return string
     */
    protected function evaluateExpression(string $expression, array $params = []): string
    {
        if (!str_contains($expression, '{')) {
            return trim($expression);
        }

        [$output, $parameters, $optionals] = $this->parseExpression($expression);

        foreach ($parameters as $match) {
            [$parameter, $empty, $negate, $name] = $match;

            $regex = isset($match[4]) ? "/^({$match[4]})$/" : '';
            $value = $params[(string)$name] ?? '';
            $result = $regex
                ? preg_match($regex, $value)
                : $value || (is_string($value) && $value !== '');

            if ($result xor $negate) {
                $output = str_replace($parameter, $empty ? '' : $value, $output);
            } else {
                return '';
            }
        }

        if ($optionals) {
            $args = [$output];

            foreach ($optionals as $match) {
                $args[] = $this->evaluateExpression($match, $params);
            }

            $output = sprintf(...$args);
        }

        return trim($output);
    }

    // phpcs:disable Generic.CodeAnalysis.UselessOverridingMethod -- the override changes the default allowed tags
    /**
     * The data with only the allowed tags
     *
     * @param string $data
     * @param string|null $allowableTags
     * @param bool $allowHtmlEntities
     * @return string
     */
    public function stripTags(
        $data,
        $allowableTags = self::ALLOWED_TAGS,
        $allowHtmlEntities = false
    ): string {
        return parent::stripTags($data, $allowableTags, $allowHtmlEntities);
    }
    // phpcs:enable Generic.CodeAnalysis.UselessOverridingMethod
}
