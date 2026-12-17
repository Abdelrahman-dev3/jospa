<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckUrPayConnection extends Command
{
    protected $signature = 'urpay:check-connection';

    protected $description = 'Check DNS, TCP and TLS for URPAY_BASE_URL without sending an HTTP or payment request';

    public function handle(): int
    {
        if (preg_match('/\{[a-z0-9_]+\}/i', (string) config('urpay.checkout_url_template'))) {
            $this->warn('Checkout uses a redirect template. URPAY_BASE_URL is not used to create the checkout.');

            return self::INVALID;
        }

        $url = trim((string) config('urpay.base_url'));
        $parts = parse_url($url);
        if (! filter_var($url, FILTER_VALIDATE_URL) || strtolower($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            $this->error('Set URPAY_BASE_URL to the HTTPS gateway URL without credentials.');

            return self::INVALID;
        }

        if (! extension_loaded('curl')) {
            $this->error('The PHP cURL extension is required.');

            return self::FAILURE;
        }

        $timeout = (int) config('urpay.checkout_connect_timeout', 20);
        $port = $parts['port'] ?? 443;
        $this->line("Gateway {$parts['host']}:{$port} (connect timeout {$timeout}s)");
        $curl = curl_init($url);
        if (! curl_setopt_array($curl, [
            CURLOPT_CONNECT_ONLY => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_RETURNTRANSFER => true,
        ])) {
            $this->error('Could not configure the connection check.');

            return self::FAILURE;
        }

        $connected = curl_exec($curl) !== false;
        $this->line(sprintf(
            'Elapsed seconds: DNS %.3f | TCP %.3f | TLS %.3f | Total %.3f',
            curl_getinfo($curl, CURLINFO_NAMELOOKUP_TIME),
            curl_getinfo($curl, CURLINFO_CONNECT_TIME),
            curl_getinfo($curl, CURLINFO_APPCONNECT_TIME),
            curl_getinfo($curl, CURLINFO_TOTAL_TIME)
        ));

        if (! $connected) {
            $code = curl_errno($curl);
            $this->error("cURL error {$code}: ".curl_strerror($code));

            return self::FAILURE;
        }

        $this->info('TLS connection established. No HTTP request sent. Merchant credentials were not tested.');

        return self::SUCCESS;
    }
}
