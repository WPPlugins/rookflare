<?php

declare(strict_types=1);

namespace Rookflare\Storage;

use Rookflare\Api\DeployToken;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The token comes from ROOKFLARE_DEPLOY_TOKEN in wp-config.php when set, otherwise from the settings page.
 */
final class TokenRepository
{
    private const CONFIG_CONSTANT = 'ROOKFLARE_DEPLOY_TOKEN';

    public function __construct(private readonly OptionStore $options)
    {
    }

    public function get(): ?DeployToken
    {
        return DeployToken::tryFrom($this->isFromConfig() ? constant(self::CONFIG_CONSTANT) : $this->options->get(OptionEnum::Token));
    }

    public function isFromConfig(): bool
    {
        return defined(self::CONFIG_CONSTANT);
    }

    public function save(DeployToken $token): void
    {
        $this->options->set(OptionEnum::Token, $token->value);
    }

    public function delete(): void
    {
        $this->options->delete(OptionEnum::Token);
    }
}
