<?php
/**
 * AMSVA Marketplace — Helper, Validator, Image and Mail utilities.
 */

declare(strict_types=1);

final class Helper
{
    /** Absolute URL for an application path. */
    public static function url(string $amsva_path = '/'): string
    {
        $amsva_base = Config::baseUrl();

        if ($amsva_path === '' || $amsva_path === '/') {
            return $amsva_base === '' ? '/' : $amsva_base . '/';
        }

        return $amsva_base . '/' . ltrim($amsva_path, '/');
    }

    /** Absolute URL for a file inside the public assets folder. */
    public static function asset(string $amsva_path): string
    {
        return self::url('/assets/' . ltrim($amsva_path, '/'));
    }

    /** Absolute URL for an uploaded file (or a placeholder when missing). */
    public static function upload(string $amsva_path, string $amsva_placeholder = ''): string
    {
        $amsva_path = trim((string) $amsva_path);

        if ($amsva_path === '') {
            return $amsva_placeholder !== '' ? self::asset($amsva_placeholder) : self::asset('img/placeholder.png');
        }

        if (preg_match('#^https?://#i', $amsva_path)) {
            return $amsva_path;
        }

        if (str_starts_with($amsva_path, 'assets/img/')) {
            return self::url('/' . $amsva_path);
        }
        return self::url('/storage/uploads/' . ltrim($amsva_path, '/'));
    }

    /** Format an amount using the active currency symbol. */
    public static function money(float|string|null $amsva_amount, ?string $amsva_currency = null): string
    {
        $amsva_amount   = (float) $amsva_amount;
        $amsva_currency = $amsva_currency ?? self::currency();
        $amsva_symbol   = self::currencySymbol($amsva_currency);

        return $amsva_symbol . number_format($amsva_amount, 2, '.', ',');
    }

    /** Symbol for a currency code. */
    public static function currencySymbol(string $amsva_currency): string
    {
        $amsva_map = [
            'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'INR' => '₹', 'LKR' => 'Rs. ',
            'AUD' => 'A$', 'CAD' => 'CA$', 'JPY' => '¥', 'AED' => 'د.إ',
        ];

        return $amsva_map[strtoupper($amsva_currency)] ?? ($amsva_currency . ' ');
    }

    /** Active currency code. */
    public static function currency(): string
    {
        static $amsva_cached = null;

        if ($amsva_cached !== null) {
            return $amsva_cached;
        }

        $amsva_cached = strtoupper((string) Config::get('store.base_currency', 'USD'));
        return $amsva_cached;
    }

    /** Convert a title into a URL slug. */
    public static function slug(string $amsva_text, string $amsva_separator = '-'): string
    {
        $amsva_text = trim((string) $amsva_text);
        $amsva_text = strtolower($amsva_text);
        $amsva_text = preg_replace('#[^a-z0-9]+#', $amsva_separator, $amsva_text) ?? '';
        $amsva_text = trim($amsva_text, $amsva_separator);

        return $amsva_text !== '' ? $amsva_text : 'item-' . substr(md5((string) microtime(true)), 0, 8);
    }

    /** Truncate text to a maximum length. */
    public static function limit(string $amsva_text, int $amsva_length = 120, string $amsva_end = '...'): string
    {
        $amsva_text = trim(strip_tags((string) $amsva_text));

        if (function_exists('mb_strlen') && mb_strlen($amsva_text) <= $amsva_length) {
            return $amsva_text;
        }

        if (! function_exists('mb_strlen') && strlen($amsva_text) <= $amsva_length) {
            return $amsva_text;
        }

        if (function_exists('mb_substr')) {
            return rtrim(mb_substr($amsva_text, 0, $amsva_length)) . $amsva_end;
        }

        return rtrim(substr($amsva_text, 0, $amsva_length)) . $amsva_end;
    }

    /** Format a stored datetime for display. */
    public static function date(?string $amsva_datetime, string $amsva_format = 'd M Y, h:i A'): string
    {
        if (empty($amsva_datetime) || $amsva_datetime === '0000-00-00 00:00:00') {
            return '—';
        }

        $amsva_timestamp = strtotime($amsva_datetime);

        return $amsva_timestamp === false ? '—' : date($amsva_format, $amsva_timestamp);
    }

    /** Short date only. */
    public static function day(?string $amsva_datetime): string
    {
        return self::date($amsva_datetime, 'd M Y');
    }

    /** Human label + CSS class for an order status. */
    public static function orderStatus(string $amsva_status): array
    {
        $amsva_map = [
            'pending'         => ['Pending',         'warning'],
            'pending_payment' => ['Pending Payment', 'secondary'],
            'processing'      => ['Processing',      'info'],
            'completed'       => ['Completed',       'success'],
            'canceled'        => ['Canceled',        'danger'],
            'closed'          => ['Closed',          'dark'],
            'fraud'           => ['Fraud',           'danger'],
            'holded'          => ['On Hold',         'secondary'],
        ];

        $amsva_entry = $amsva_map[$amsva_status] ?? [ucfirst(str_replace('_', ' ', $amsva_status)), 'secondary'];

        return ['label' => $amsva_entry[0], 'class' => $amsva_entry[1]];
    }

    /** Human label + CSS class for an invoice / refund / shipment state. */
    public static function docStatus(string $amsva_status): array
    {
        $amsva_map = [
            'paid'          => ['Paid',          'success'],
            'pending'       => ['Pending',       'warning'],
            'refunded'      => ['Refunded',      'info'],
            'overdue'       => ['Overdue',       'danger'],
            'canceled'      => ['Canceled',      'danger'],
            'processing'    => ['Processing',    'info'],
            'completed'     => ['Completed',     'success'],
        ];

        $amsva_entry = $amsva_map[$amsva_status] ?? [ucfirst(str_replace('_', ' ', $amsva_status)), 'secondary'];

        return ['label' => $amsva_entry[0], 'class' => $amsva_entry[1]];
    }

    /** ISO country list used by the address forms. */
    public static function countries(): array
    {
        return [
            'AF' => 'Afghanistan', 'AL' => 'Albania', 'DZ' => 'Algeria', 'AR' => 'Argentina', 'AU' => 'Australia',
            'AT' => 'Austria', 'BH' => 'Bahrain', 'BD' => 'Bangladesh', 'BE' => 'Belgium', 'BR' => 'Brazil',
            'BG' => 'Bulgaria', 'CA' => 'Canada', 'CL' => 'Chile', 'CN' => 'China', 'CO' => 'Colombia',
            'HR' => 'Croatia', 'CY' => 'Cyprus', 'CZ' => 'Czech Republic', 'DK' => 'Denmark', 'EG' => 'Egypt',
            'EE' => 'Estonia', 'FI' => 'Finland', 'FR' => 'France', 'DE' => 'Germany', 'GH' => 'Ghana',
            'GR' => 'Greece', 'HK' => 'Hong Kong', 'HU' => 'Hungary', 'IS' => 'Iceland', 'IN' => 'India',
            'ID' => 'Indonesia', 'IR' => 'Iran', 'IQ' => 'Iraq', 'IE' => 'Ireland', 'IL' => 'Israel',
            'IT' => 'Italy', 'JP' => 'Japan', 'JO' => 'Jordan', 'KZ' => 'Kazakhstan', 'KE' => 'Kenya',
            'KW' => 'Kuwait', 'LB' => 'Lebanon', 'LK' => 'Sri Lanka', 'MY' => 'Malaysia', 'MV' => 'Maldives',
            'MT' => 'Malta', 'MX' => 'Mexico', 'MA' => 'Morocco', 'MM' => 'Myanmar', 'NL' => 'Netherlands',
            'NZ' => 'New Zealand', 'NG' => 'Nigeria', 'NO' => 'Norway', 'OM' => 'Oman', 'PK' => 'Pakistan',
            'PH' => 'Philippines', 'PL' => 'Poland', 'PT' => 'Portugal', 'QA' => 'Qatar', 'RO' => 'Romania',
            'RU' => 'Russia', 'SA' => 'Saudi Arabia', 'RS' => 'Serbia', 'SG' => 'Singapore', 'SK' => 'Slovakia',
            'SI' => 'Slovenia', 'ZA' => 'South Africa', 'KR' => 'South Korea', 'ES' => 'Spain', 'SE' => 'Sweden',
            'CH' => 'Switzerland', 'TW' => 'Taiwan', 'TH' => 'Thailand', 'TR' => 'Turkey', 'UA' => 'Ukraine',
            'AE' => 'United Arab Emirates', 'GB' => 'United Kingdom', 'US' => 'United States', 'VN' => 'Vietnam',
        ];
    }

    /** Build the pagination array used by the shared partial. */
    public static function paginate(int $amsva_total, int $amsva_per_page, int $amsva_current, string $amsva_base_url, array $amsva_query = []): array
    {
        $amsva_last = max(1, (int) ceil($amsva_total / max(1, $amsva_per_page)));
        $amsva_current = min(max(1, $amsva_current), $amsva_last);

        $amsva_from = $amsva_total === 0 ? 0 : (($amsva_current - 1) * $amsva_per_page) + 1;
        $amsva_to   = min($amsva_total, $amsva_current * $amsva_per_page);

        $amsva_window = [];
        $amsva_start  = max(1, $amsva_current - 2);
        $amsva_end    = min($amsva_last, $amsva_current + 2);

        for ($amsva_i = $amsva_start; $amsva_i <= $amsva_end; $amsva_i++) {
            $amsva_window[] = $amsva_i;
        }

        $amsva_build = static function (int $amsva_page) use ($amsva_base_url, $amsva_query): string {
            $amsva_query['page'] = $amsva_page;

            return Helper::url($amsva_base_url) . '?' . http_build_query($amsva_query);
        };

        return [
            'amsva_total'    => $amsva_total,
            'amsva_per_page' => $amsva_per_page,
            'amsva_current'  => $amsva_current,
            'amsva_last'     => $amsva_last,
            'amsva_from'     => $amsva_from,
            'amsva_to'       => $amsva_to,
            'amsva_pages'    => $amsva_window,
            'amsva_prev_url' => $amsva_current > 1 ? $amsva_build($amsva_current - 1) : null,
            'amsva_next_url' => $amsva_current < $amsva_last ? $amsva_build($amsva_current + 1) : null,
            'amsva_page_url' => static fn (int $amsva_page): string => $amsva_build($amsva_page),
        ];
    }

    /** Random token used for password resets and API tokens. */
    public static function token(int $amsva_length = 40): string
    {
        return substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes($amsva_length))), 0, $amsva_length);
    }

    /** bcrypt has a 72-byte limit; reject rather than silently truncate. */
    public static function validNewPassword(mixed $value): bool
    {
        return is_string($value) && strlen($value) >= 12 && strlen($value) <= 72 && !str_contains($value, "\0");
    }

    /** Avoid bcrypt's silent truncation when checking existing passwords. */
    public static function verifyPassword(mixed $value, string $hash): bool
    {
        return is_string($value) && strlen($value) <= 72 && !str_contains($value, "\0") && password_verify($value, $hash);
    }

    /** Prevent untrusted CSV cells from being interpreted as spreadsheet formulas. */
    public static function csvSafeCell(mixed $value): mixed
    {
        if (!is_string($value)) return $value;
        return preg_match('/\A(?:[\x00-\x20]*[=+@-]|[\t\r\n])/', $value) ? "'" . $value : $value;
    }

    /** Hash a password. */
    public static function hash(string $amsva_plain): string
    {
        return password_hash($amsva_plain, PASSWORD_BCRYPT, ['cost' => (int) Config::get('security.bcrypt_cost', 10)]);
    }

    /** Mask an e-mail address for display. */
    public static function maskEmail(string $amsva_email): string
    {
        [$amsva_user, $amsva_domain] = array_pad(explode('@', $amsva_email, 2), 2, '');

        $amsva_len = strlen($amsva_user);

        return $amsva_len <= 2 ? $amsva_email : substr($amsva_user, 0, 2) . str_repeat('*', max(1, $amsva_len - 2)) . '@' . $amsva_domain;
    }

    /** Initials for an avatar placeholder. */
    public static function initials(string $amsva_first, string $amsva_last = ''): string
    {
        return strtoupper(substr($amsva_first, 0, 1) . substr($amsva_last, 0, 1));
    }
}

final class Validator
{
    /** @var array<string,string> */
    private array $amsva_errors = [];

    public function __construct(private array $amsva_data = [], private array $amsva_rules = [])
    {
    }

    /** Validate and return $this for chaining with passes()/errors(). */
    public function validate(): static
    {
        foreach ($this->amsva_rules as $amsva_field => $amsva_rule_string) {
            $amsva_value = $this->amsva_data[$amsva_field] ?? null;

            foreach (explode('|', (string) $amsva_rule_string) as $amsva_rule) {
                [$amsva_name, $amsva_parameter] = array_pad(explode(':', $amsva_rule, 2), 2, null);

                if ($amsva_name === 'nullable' && $this->isBlank($amsva_value)) {
                    break;
                }

                if ($amsva_name === 'required' && $this->isBlank($amsva_value)) {
                    $this->amsva_errors[$amsva_field] = $this->label($amsva_field) . ' is required.';
                    break;
                }

                if ($this->isBlank($amsva_value) && $amsva_name !== 'required') {
                    continue;
                }

                $amsva_error = $this->check((string) $amsva_name, $amsva_value, $amsva_parameter, $amsva_field);

                if ($amsva_error !== null) {
                    $this->amsva_errors[$amsva_field] = $amsva_error;
                    break;
                }
            }
        }

        return $this;
    }

    private function check(string $amsva_rule, mixed $amsva_value, ?string $amsva_parameter, string $amsva_field): ?string
    {
        $amsva_label = $this->label($amsva_field);
        $amsva_string = is_scalar($amsva_value) ? (string) $amsva_value : '';

        return match ($amsva_rule) {
            'email'    => filter_var($amsva_string, FILTER_VALIDATE_EMAIL) ? null : $amsva_label . ' must be a valid email address.',
            'numeric'  => is_numeric($amsva_string) ? null : $amsva_label . ' must be a number.',
            'integer'  => preg_match('/^-?\d+$/', $amsva_string) ? null : $amsva_label . ' must be an integer.',
            'min'      => strlen($amsva_string) >= (int) $amsva_parameter ? null : sprintf('%s must be at least %s characters.', $amsva_label, $amsva_parameter),
            'max'      => strlen($amsva_string) <= (int) $amsva_parameter ? null : sprintf('%s may not be greater than %s characters.', $amsva_label, $amsva_parameter),
            'confirmed'=> ($this->amsva_data[$amsva_field . '_confirmation'] ?? null) === $amsva_value ? null : $amsva_label . ' confirmation does not match.',
            'in'       => in_array($amsva_string, explode(',', (string) $amsva_parameter), true) ? null : $amsva_label . ' has an invalid value.',
            'url'      => filter_var($amsva_string, FILTER_VALIDATE_URL) ? null : $amsva_label . ' must be a valid URL.',
            'accepted' => in_array($amsva_value, [1, '1', 'on', 'yes', true], true) ? null : $amsva_label . ' must be accepted.',
            default    => null,
        };
    }

    private function isBlank(mixed $amsva_value): bool
    {
        return $amsva_value === null || $amsva_value === '' || (is_array($amsva_value) && count($amsva_value) === 0);
    }

    private function label(string $amsva_field): string
    {
        return ucfirst(str_replace('_', ' ', $amsva_field));
    }

    public function passes(): bool
    {
        return count($this->amsva_errors) === 0;
    }

    public function fails(): bool
    {
        return ! $this->passes();
    }

    public function errors(): array
    {
        return $this->amsva_errors;
    }

    public function firstError(): string
    {
        return (string) (reset($this->amsva_errors) ?: 'Something went wrong.');
    }

    /** Validate a single value against one rule. */
    public static function checkValue(mixed $amsva_value, string $amsva_rule): bool
    {
        return (new self(['field' => $amsva_value], ['field' => $amsva_rule]))->validate()->passes();
    }
}

final class Image
{
    /**
     * Store one uploaded file inside storage/uploads/<folder>.
     * Returns the relative path (e.g. "product/abc123.jpg") or null on failure.
     */
    public static function store(?array $amsva_file, string $amsva_folder = 'general', int $amsva_max_width = 1600): ?string
    {
        if ($amsva_file === null || empty($amsva_file['tmp_name']) || ! is_uploaded_file($amsva_file['tmp_name'])) {
            return null;
        }

        if (($amsva_file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return null;
        }

        $amsva_max_kb = (int) Config::get('catalog.product_image_max_kb', 4096);

        if (($amsva_file['size'] ?? 0) > $amsva_max_kb * 1024) {
            return null;
        }

        $amsva_info = @getimagesize((string) $amsva_file['tmp_name']);

        if ($amsva_info === false) {
            return null;
        }

        $amsva_allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];

        if (! isset($amsva_allowed[$amsva_info[2]])) {
            return null;
        }

        $amsva_extension = $amsva_allowed[$amsva_info[2]];
        $amsva_directory = Config::storagePath('uploads/' . trim($amsva_folder, '/'));
        $amsva_filename  = date('Ymd') . '-' . substr(md5((string) microtime(true) . random_int(1, 999999)), 0, 12) . '.' . $amsva_extension;
        $amsva_target    = $amsva_directory . '/' . $amsva_filename;

        if (! move_uploaded_file((string) $amsva_file['tmp_name'], $amsva_target)) {
            return null;
        }

        self::resize($amsva_target, $amsva_max_width);

        return trim($amsva_folder, '/') . '/' . $amsva_filename;
    }

    /** Store every file from a "multiple" upload; returns the list of stored paths. */
    public static function storeMany(array $amsva_files, string $amsva_folder = 'general'): array
    {
        $amsva_stored = [];

        foreach ($amsva_files as $amsva_file) {
            $amsva_path = self::store($amsva_file, $amsva_folder);

            if ($amsva_path !== null) {
                $amsva_stored[] = $amsva_path;
            }
        }

        return $amsva_stored;
    }

    /** Down-scale an image so it never exceeds $amsva_max_width pixels (GD when available). */
    public static function resize(string $amsva_path, int $amsva_max_width = 1600): void
    {
        if (! function_exists('imagecreatefromstring')) {
            return;
        }

        $amsva_info = @getimagesize($amsva_path);

        if ($amsva_info === false || $amsva_info[0] <= $amsva_max_width) {
            return;
        }

        $amsva_source = @imagecreatefromstring((string) file_get_contents($amsva_path));

        if ($amsva_source === false) {
            return;
        }

        $amsva_ratio  = $amsva_max_width / $amsva_info[0];
        $amsva_height = (int) round($amsva_info[1] * $amsva_ratio);
        $amsva_canvas = imagecreatetruecolor($amsva_max_width, $amsva_height);

        imagealphablending($amsva_canvas, false);
        imagesavealpha($amsva_canvas, true);
        imagecopyresampled($amsva_canvas, $amsva_source, 0, 0, 0, 0, $amsva_max_width, $amsva_height, $amsva_info[0], $amsva_info[1]);

        match ($amsva_info[2]) {
            IMAGETYPE_PNG  => imagepng($amsva_canvas, $amsva_path, 8),
            IMAGETYPE_GIF  => imagegif($amsva_canvas, $amsva_path),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($amsva_canvas, $amsva_path, 82) : null,
            default        => imagejpeg($amsva_canvas, $amsva_path, 85),
        };

        imagedestroy($amsva_source);
        imagedestroy($amsva_canvas);
    }
}

final class Mail
{
    /** Send (or log) a transactional e-mail. Always succeeds so checkout never breaks. */
    public static function send(string $amsva_to, string $amsva_subject, string $amsva_body): bool
    {
        $amsva_from = Config::get('mail.from.address', 'no-reply@amsva-marketplace.test');
        $amsva_name = Config::get('mail.from.name', 'AMSVA Marketplace');
        $amsva_transport = (string) Config::get('mail.transport', 'log');

        if ($amsva_transport === 'log' || ! function_exists('mail')) {
            $amsva_log_dir = Config::storagePath('logs');
            $amsva_entry   = sprintf(
                "[%s] To: %s\nSubject: %s\nFrom: %s <%s>\n\n%s\n\n%s\n",
                date('Y-m-d H:i:s'),
                $amsva_to,
                $amsva_subject,
                $amsva_name,
                $amsva_from,
                $amsva_body,
                str_repeat('-', 70)
            );

            @file_put_contents($amsva_log_dir . '/mail.log', $amsva_entry, FILE_APPEND | LOCK_EX);

            return true;
        }

        $amsva_headers = sprintf("From: %s <%s>\r\nContent-Type: text/html; charset=UTF-8\r\n", $amsva_name, $amsva_from);

        return @mail($amsva_to, $amsva_subject, $amsva_body, $amsva_headers);
    }
}
