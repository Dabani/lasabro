<?php

declare(strict_types=1);

namespace Lasabro\Framework\Packages;

use Lasabro\Framework\Plugin\PluginException;

/** A package operation was refused or failed. The message is written for the operator. */
class PackageException extends PluginException
{
}
