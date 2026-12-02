<?php
/**
 * AMSVA Marketplace — Router and View renderer.
 */

declare(strict_types=1);

final class Router
{
    /** @var array<string, array<int, array{0: string, 1: mixed}>> */
    private array $amsva_routes = [];

    /** @var array<string, mixed> */
    private array $amsva_params = [];

    private ?string $amsva_matched = null;

    private mixed $amsva_matched_handler = null;

    public function get(string $amsva_uri, mixed $amsva_handler): void
    {
        $this->addRoute('GET', $amsva_uri, $amsva_handler);
    }

    public function post(string $amsva_uri, mixed $amsva_handler): void
    {
        $this->addRoute('POST', $amsva_uri, $amsva_handler);
    }

    public function put(string $amsva_uri, mixed $amsva_handler): void
    {
        $this->addRoute('PUT', $amsva_uri, $amsva_handler);
    }

    public function delete(string $amsva_uri, mixed $amsva_handler): void
    {
        $this->addRoute('DELETE', $amsva_uri, $amsva_handler);
    }

    /** Register the same handler for GET and POST. */
    public function any(string $amsva_uri, mixed $amsva_handler): void
    {
        $this->addRoute('GET', $amsva_uri, $amsva_handler);
        $this->addRoute('POST', $amsva_uri, $amsva_handler);
    }

    private function addRoute(string $amsva_method, string $amsva_uri, mixed $amsva_handler): void
    {
        $this->amsva_routes[$amsva_method][] = [$amsva_uri, $amsva_handler];
    }

    /** Match the current request; returns true when a route was found. */
    public function match(string $amsva_method, string $amsva_path): bool
    {
        $this->amsva_params = [];

        $amsva_routes = $this->amsva_routes[$amsva_method] ?? [];

        foreach ($amsva_routes as $amsva_route) {
            [$amsva_uri, $amsva_handler] = $amsva_route;

            $amsva_pattern = $this->compile($amsva_uri);

            if (preg_match($amsva_pattern, $amsva_path, $amsva_matches)) {
                $this->amsva_matched = $amsva_uri;
                $this->amsva_matched_handler = $amsva_handler;

                foreach ($amsva_matches as $amsva_key => $amsva_value) {
                    if (is_string($amsva_key)) {
                        $this->amsva_params[$amsva_key] = rawurldecode((string) $amsva_value);
                    }
                }

                return true;
            }
        }

        return false;
    }

    /** Turn "/admin/products/edit/{id}" into a matching regular expression. */
    private function compile(string $amsva_uri): string
    {
        $amsva_pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $amsva_uri);

        return '#^' . str_replace('#', '\#', (string) $amsva_pattern) . '$#u';
    }

    /** The handler captured by the last successful match(). */
    public function matchedHandler(): mixed
    {
        return $this->amsva_matched_handler;
    }

    /** Parameters captured by the last successful match(). */
    public function params(): array
    {
        return $this->amsva_params;
    }

    public function param(string $amsva_key, string $amsva_default = ''): string
    {
        $amsva_value = $this->amsva_params[$amsva_key] ?? $amsva_default;

        return is_scalar($amsva_value) ? (string) $amsva_value : $amsva_default;
    }

    /** Build a URL from a registered URI template plus placeholders. */
    public static function url(string $amsva_uri, array $amsva_params = []): string
    {
        $amsva_path = $amsva_uri;

        foreach ($amsva_params as $amsva_key => $amsva_value) {
            $amsva_path = str_replace('{' . $amsva_key . '}', rawurlencode((string) $amsva_value), $amsva_path);
        }

        return Helper::url($amsva_path);
    }
}

final class View
{
    /** Render a template inside an optional layout and echo it. */
    public static function render(string $amsva_template, array $amsva_data = [], ?string $amsva_layout = null): void
    {
        $amsva_content = self::make($amsva_template, $amsva_data);

        if ($amsva_layout === null) {
            echo $amsva_content;

            return;
        }

        $amsva_data['amsva_content'] = $amsva_content;

        echo self::make($amsva_layout, $amsva_data);
    }

    /** Render a template and return the markup. */
    public static function make(string $amsva_template, array $amsva_data = []): string
    {
        $amsva_file = Config::rootPath() . '/views/' . $amsva_template . '.php';

        if (! is_file($amsva_file)) {
            throw new RuntimeException('View not found: ' . $amsva_template);
        }

        $amsva_level = ob_get_level();
        ob_start();

        try {
            (static function (string $amsva_file, array $amsva_data): void {
                extract($amsva_data, EXTR_SKIP);
                require $amsva_file;
            })($amsva_file, $amsva_data);
        } catch (Throwable $amsva_throwable) {
            while (ob_get_level() > $amsva_level) {
                ob_end_clean();
            }

            throw $amsva_throwable;
        }

        return (string) ob_get_clean();
    }

    /** Escape a value for safe HTML output. */
    public static function e(mixed $amsva_value): string
    {
        return htmlspecialchars((string) $amsva_value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
