<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Simulated mail transport for local development.
 *
 * Writes links containing single-use tokens to a dedicated, gitignored file.
 * Never used outside development/debug mode.
 */
final class MailSimulator
{
    private Config $config;
    private string $logDirectory;
    private string $logFile;

    public function __construct(Config $config, string $logDirectory)
    {
        $this->config = $config;
        $this->logDirectory = rtrim($logDirectory, '/\\');
        $this->logFile = $this->logDirectory . DIRECTORY_SEPARATOR . 'liens-simules.log';
    }

    public function envoyerLien(string $objet, string $lien): void
    {
        if (!$this->config->isDebug()) {
            return;
        }

        if (
            !is_dir($this->logDirectory)
            && !mkdir($this->logDirectory, 0775, true)
            && !is_dir($this->logDirectory)
        ) {
            return;
        }

        $ligne = sprintf('[%s] %s : %s%s', date('Y-m-d H:i:s'), $objet, $lien, PHP_EOL);

        if (file_put_contents($this->logFile, $ligne, FILE_APPEND | LOCK_EX) === false) {
            return;
        }

        @chmod($this->logFile, 0600);
    }
}
