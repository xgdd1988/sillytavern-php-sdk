<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

use SillyTavern\SDK\Client;

/**
 * Base class for all API resource groups.
 */
abstract class AbstractResource
{
    public function __construct(protected readonly Client $client)
    {
    }
}
