<?php

declare(strict_types=1);

namespace FakeRerp\Config;

use Dotenv\Dotenv;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Loads `.env` and resolves the settings each command needs, asking the
 * user interactively for anything that is missing instead of failing
 * outright (per the project's "ask when in doubt" rule) and offering to
 * persist the answer back to `.env` for next time.
 */
final class EnvConfig
{
    private string $envPath;

    public function __construct(?string $envPath = null)
    {
        $this->envPath = $envPath ?? dirname(__DIR__, 2);

        if (is_file($this->envPath . '/.env')) {
            Dotenv::createImmutable($this->envPath)->safeLoad();
        }
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?: null;

        return $value !== null && $value !== '' ? $value : $default;
    }

    public function getInt(string $key, int $default): int
    {
        $value = $this->get($key);

        return $value !== null ? (int) $value : $default;
    }

    /**
     * Returns the value for `$key`, or interactively asks for it (and
     * optionally saves it to `.env`) when it is not already configured.
     */
    public function require(string $key, SymfonyStyle $io, string $question, bool $hidden = false): string
    {
        $value = $this->get($key);

        if ($value !== null) {
            return $value;
        }

        $ask = new Question($question);
        $ask->setHidden($hidden);
        $ask->setHiddenFallback(false);

        $value = (string) $io->askQuestion($ask);

        if ($value === '') {
            throw new \RuntimeException("[{$key}] is required to continue.");
        }

        $_ENV[$key] = $value;
        putenv("{$key}={$value}");

        if ($io->confirm("Save {$key} to .env for future runs?", true)) {
            $this->persist($key, $value);
        }

        return $value;
    }

    private function persist(string $key, string $value): void
    {
        $envFile = $this->envPath . '/.env';
        $line = $key . '=' . $value;

        if (!is_file($envFile)) {
            file_put_contents($envFile, $line . PHP_EOL);

            return;
        }

        $contents = file_get_contents($envFile);
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

        if (preg_match($pattern, $contents) === 1) {
            $contents = preg_replace($pattern, $line, $contents);
        } else {
            $contents = rtrim($contents, PHP_EOL) . PHP_EOL . $line . PHP_EOL;
        }

        file_put_contents($envFile, $contents);
    }
}
