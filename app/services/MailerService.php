<?php

namespace App\Services;

use Mailtrap\Api\EmailsSendApiInterface;
use Symfony\Component\Mime\Address;
use Mailtrap\Mime\MailtrapEmail;
use Mailtrap\MailtrapClient;
use App\Helpers\ViewHelper;
use App\Helpers\EnvLoader;

class MailerService {
    private static ?self $instance = null;
    private EmailsSendApiInterface $client;
    private string $fromAddr;
    private string $fromName;
    private bool $isSandbox;

    private function __construct() {
        EnvLoader::load();
        $apiKey  = $_ENV["MAILTRAP_API_KEY"];
        $inboxId = $_ENV["MAILTRAP_INBOX_ID"];

        $this->client = MailtrapClient::initSendingEmails(
            apiKey: $apiKey,
            isSandbox: (bool) $inboxId,
            inboxId: $inboxId ?: null
        );

        $this->isSandbox = (bool)$inboxId;
        $this->fromAddr  = $_ENV["MAIL_FROM"];
        $this->fromName  = $_ENV["MAIL_FROM_NAME"];
    }

    public static function get(): self {
        return self::$instance ??= new self();
    }

    public function sendPasswordResetEmail(string $toEmail, string $firstName, string $rawToken): bool {
        $resetUrl = $this->buildResetUrl($rawToken);
        $htmlBody = ViewHelper::render(__DIR__ . "/../templates/reset-password.php",
            ["firstName" => $firstName, "resetUrl" => $resetUrl]
        );

        $textBody = "Pozdravljen {$firstName},\n\n"
            . "Za ponastavitev gesla odpri povezavo: {$resetUrl}\n"
            . "Če zahteve nisi sprožil ti, to sporočilo ignoriraj.";

        $email = (new MailtrapEmail())
            ->from(new Address($this->fromAddr, $this->fromName))
            ->to(new Address($toEmail, $firstName))
            ->subject("Ponastavitev gesla")
            ->html($htmlBody)
            ->text($textBody)
            ->category("password-reset")
            ->customVariables(["sandbox" => (string)$this->isSandbox]);

        return (bool)$this->client->send($email);
    }

    private function buildResetUrl(string $rawToken): string {
        $appUrl = defined("BASE_URL") ? rtrim(BASE_URL, "/") : "";

        if (!$appUrl || !parse_url($appUrl, PHP_URL_HOST)) {
            $scheme = $_SERVER["HTTP_X_FORWARDED_PROTO"]
                ?? ((isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http");
            $host   = $_SERVER["HTTP_HOST"] ?? "localhost";
            $base   = defined("BASE_URL") ? rtrim(BASE_URL, "/") : "";
            $appUrl = $scheme . "://" . $host . $base;
        }
        return rtrim($appUrl, "/") . "/password/reset?token=" . urlencode($rawToken);
    }

    public function sendActivationEmail(string $toEmail, string $firstName, string $activationCode): bool {
        error_log($activationCode);
        $activationUrl = $this->buildActivationUrl($toEmail, $activationCode);
        $htmlBody = ViewHelper::render(__DIR__ . "/../templates/activation-email.php",
            ["firstName" => $firstName, "activationCode" => $activationCode, "activationUrl" => $activationUrl]
        );

        $textBody = "Pozdravljen {$firstName},\n\n"
            . "Hvala za registracijo! Za aktivacijo računa vnesite naslednjo aktivacijsko kodo:\n\n"
            . "{$activationCode}\n\n"
            . "Lahko tudi odprete povezavo: " . $this->buildActivationUrl($toEmail, $activationCode) . "\n\n"
            . "Če nisi zahteval registracije, to sporočilo ignoriraj.";

        $email = (new MailtrapEmail())
            ->from(new Address($this->fromAddr, $this->fromName))
            ->to(new Address($toEmail, $firstName))
            ->subject("Aktivacija računa - FoodIQ")
            ->html($htmlBody)
            ->text($textBody)
            ->category("account-activation")
            ->customVariables(["sandbox" => (string)$this->isSandbox]);

        return (bool)$this->client->send($email);
    }

    private function buildActivationUrl(string $email, string $activationCode): string {
        $appUrl = defined("BASE_URL") ? rtrim(BASE_URL, "/") : "";

        if (!$appUrl || !parse_url($appUrl, PHP_URL_HOST)) {
            $scheme = $_SERVER["HTTP_X_FORWARDED_PROTO"]
                ?? ((isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http");
            $host   = $_SERVER["HTTP_HOST"] ?? "localhost";
            $base   = defined("BASE_URL") ? rtrim(BASE_URL, "/") : "";
            $appUrl = $scheme . "://" . $host . $base;
        }
        return rtrim($appUrl, "/") . "/activate?email=" . urlencode($email) . "&code=" . urlencode($activationCode);
    }
}
