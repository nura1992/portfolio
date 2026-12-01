<?php
/**
 * Mail transport (native mail(), SMTP or log).
 *
 * A compact SMTP client is included so cPanel deployments work without
 * Composer or external libraries.
 */

declare(strict_types=1);

namespace Core;

use RuntimeException;

final class Mailer
{
    /** @var array<string, mixed> */
    private array $config;

    /** @var array<int, array{to: string, subject: string, body: string, headers: array<string, string>}> */
    private array $log = [];

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function send(string $to, string $subject, string $htmlBody, array $options = []): bool
    {
        $fromEmail = (string) ($options['from_email'] ?? $this->config['from_email'] ?? 'no-reply@localhost');
        $fromName = (string) ($options['from_name'] ?? $this->config['from_name'] ?? config('app.name'));
        $replyTo = (string) ($options['reply_to'] ?? $fromEmail);

        $headers = [
            'From' => $this->formatAddress($fromEmail, $fromName),
            'Reply-To' => $replyTo,
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Mailer' => 'NuraPortfolio/' . config('app.version', '1'),
        ];

        $driver = strtolower((string) ($this->config['driver'] ?? 'mail'));

        return match ($driver) {
            'log' => $this->logTransport($to, $subject, $htmlBody, $headers),
            'smtp' => $this->smtpTransport($to, $subject, $htmlBody, $headers),
            default => $this->phpMailTransport($to, $subject, $htmlBody, $headers),
        };
    }

    private function formatAddress(string $email, string $name = ''): string
    {
        if ($name === '') {
            return $email;
        }
        return sprintf('%s <%s>', $name, $email);
    }

    private function phpMailTransport(string $to, string $subject, string $body, array $headers): bool
    {
        $headerLines = [];
        foreach ($headers as $key => $value) {
            $headerLines[] = $key . ': ' . $value;
        }
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        return @mail($to, $encodedSubject, $body, implode("\r\n", $headerLines));
    }

    private function logTransport(string $to, string $subject, string $body, array $headers): bool
    {
        $this->log[] = ['to' => $to, 'subject' => $subject, 'body' => $body, 'headers' => $headers];
        $dir = config('paths.storage') . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(
            $dir . '/mail.log',
            sprintf("[%s] To: %s | Subject: %s\n%s\n\n", date('Y-m-d H:i:s'), $to, $subject, strip_tags($body)),
            FILE_APPEND
        );
        return true;
    }

    private function smtpTransport(string $to, string $subject, string $body, array $headers): bool
    {
        $smtp = $this->config['smtp'] ?? [];
        $host = (string) ($smtp['host'] ?? '');
        $port = (int) ($smtp['port'] ?? 587);
        $user = (string) ($smtp['user'] ?? '');
        $pass = (string) ($smtp['pass'] ?? '');
        $secure = strtolower((string) ($smtp['secure'] ?? 'tls'));

        if ($host === '') {
            throw new RuntimeException('SMTP host is not configured.');
        }

        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $prefix = $secure === 'ssl' ? 'ssl://' : '';
        $socket = @stream_socket_client($prefix . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if ($socket === false) {
            throw new RuntimeException('SMTP connection failed: ' . $errstr);
        }
        stream_set_timeout($socket, 15);

        $expect = static function ($socket, array $codes) {
            $response = '';
            while (($line = fgets($socket, 515)) !== false) {
                $response .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            $code = (int) substr($response, 0, 3);
            if (!in_array($code, $codes, true)) {
                throw new RuntimeException('SMTP error: ' . trim($response));
            }
            return $code;
        };
        $write = static function ($socket, string $command) {
            fwrite($socket, $command . "\r\n");
        };

        $expect($socket, [220]);
        $write($socket, 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
        $expect($socket, [250]);

        if ($secure === 'tls') {
            $write($socket, 'STARTTLS');
            $expect($socket, [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Unable to negotiate TLS with SMTP server.');
            }
            $write($socket, 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
            $expect($socket, [250]);
        }

        if ($user !== '') {
            $write($socket, 'AUTH LOGIN');
            $expect($socket, [334]);
            $write($socket, base64_encode($user));
            $expect($socket, [334]);
            $write($socket, base64_encode($pass));
            $expect($socket, [235]);
        }

        $from = (string) ($this->config['from_email'] ?? 'no-reply@localhost');
        $write($socket, 'MAIL FROM:<' . $from . '>');
        $expect($socket, [250]);
        $write($socket, 'RCPT TO:<' . $to . '>');
        $expect($socket, [250, 251]);
        $write($socket, 'DATA');
        $expect($socket, [354]);

        $data = 'To: ' . $to . "\r\n";
        $data .= 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n";
        $data .= 'Date: ' . date('r') . "\r\n";
        foreach ($headers as $key => $value) {
            $data .= $key . ': ' . $value . "\r\n";
        }
        $data .= "\r\n" . $body . "\r\n.";
        $write($socket, $data);
        $expect($socket, [250]);
        $write($socket, 'QUIT');
        fclose($socket);
        return true;
    }

    public function log(): array
    {
        return $this->log;
    }
}
