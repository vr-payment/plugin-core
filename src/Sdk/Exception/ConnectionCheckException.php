<?php

declare(strict_types=1);

namespace VRPayment\PluginCore\Sdk\Exception;

use VRPayment\PluginCore\SharedKernel\AbstractDomainException;

/**
 * Thrown when the connection could not be checked, e.g. because the API could not be reached.
 */
class ConnectionCheckException extends AbstractDomainException
{
}
