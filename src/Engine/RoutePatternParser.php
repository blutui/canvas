<?php
namespace Blutui\Canvas\Engine;

class RoutePatternParser
{
    /**
     * Convert Next.js-style route pattern to Laravel route parameter.
     * Examples:
     *   [slug].html => {slug}.html
     *   [...slug].html => {slug}.html (catch-all)
     *   [[..slug]].html => {slug?}.html (optional catch-all)
     */
    public static function parse(string $pattern): array
    {
        $route = $pattern;
        $isCatchAll = false;
        $isOptional = false;
        $paramName = null;

        // Match [slug], [...slug], [[..slug]]
        if (preg_match('/\[(\.\.\.)?([a-zA-Z0-9_]+)\]/', $pattern, $matches)) {
            $paramName = $matches[2];
            if (!empty($matches[1])) {
                $isCatchAll = true;
            }
            // Check for optional catch-all [[..slug]]
            if (preg_match('/\[\[\.\.([a-zA-Z0-9_]+)\]\]/', $pattern)) {
                $isOptional = true;
            }
        }

        // Replace Next.js pattern with Laravel style
        if ($paramName) {
            if ($isCatchAll) {
                $route = str_replace("[...$paramName]", "{$paramName}", $route);
            } elseif ($isOptional) {
                $route = str_replace("[[..$paramName]]", '{' . $paramName . '?}', $route);
            } else {
                $route = str_replace("[$paramName]", "{$paramName}", $route);
            }
            // Remove brackets and replace with Laravel curly braces
            $route = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '{$1}', $route);
        }

        return [
            'laravel' => $route,
            'param' => $paramName,
            'catchAll' => $isCatchAll,
            'optional' => $isOptional,
        ];
    }
}
