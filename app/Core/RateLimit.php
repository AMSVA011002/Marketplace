<?php
/** Atomic, host-local IP rate limiting. REMOTE_ADDR only; proxy headers are untrusted. */
declare(strict_types=1);
final class RateLimit
{
    public static function check(string $scope, string $address, int $limit, int $window, ?int $now = null): bool
    {
        if (!preg_match('/\A[a-z_]{1,40}\z/', $scope) || $limit < 1 || $window < 1) return false;
        $now = $now ?? time();
        $ip = filter_var($address, FILTER_VALIDATE_IP) ? (string) inet_ntop(inet_pton($address)) : 'unknown';
        $key = hash('sha256', $scope . ':' . $ip);
        $directory = Config::storagePath('cache') . '/security-rate-limit';
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) return false;
        // Fixed shard count bounds files; expiry is pruned while holding each shard lock.
        $file = @fopen($directory . '/' . substr($key, 0, 2) . '.json', 'c+');
        if ($file === false) return false;
        try {
            if (!flock($file, LOCK_EX)) return false;
            $data = stream_get_contents($file);
            $entries = $data === '' ? [] : json_decode((string) $data, true);
            if (!is_array($entries)) return false;
            foreach ($entries as $k => $record) {
                if (!is_array($record) || !isset($record['until'], $record['count']) || (int) $record['until'] <= $now) unset($entries[$k]);
            }
            if (!isset($entries[$key]) && count($entries) >= 10000) return false;
            $entry = $entries[$key] ?? ['until' => $now + $window, 'count' => 0];
            $allowed = (int) $entry['count'] < $limit;
            if ($allowed) $entry['count']++;
            $entries[$key] = $entry;
            $json = json_encode($entries);
            if (!is_string($json) || !rewind($file) || !ftruncate($file, 0) || fwrite($file, $json) !== strlen($json) || !fflush($file)) return false;
            return $allowed;
        } finally { flock($file, LOCK_UN); fclose($file); }
    }
}
