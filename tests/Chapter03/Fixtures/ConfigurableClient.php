<?php

declare(strict_types=1);

namespace Tests\Chapter03\Fixtures;

final class ConfigurableClient
{
    public function __construct(
        private ConfigInterface $config,
    ) {
    }

    public function setConfig(ConfigInterface $config): void
    {
        $this->config = $config;
    }

    public function currentEnv(): string
    {
        return $this->config->env();
    }
}
