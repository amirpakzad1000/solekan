<?php

declare(strict_types=1);

namespace Studiobarg\Common\Application\Bus;

/**
 * Marker interface for query objects (read-side).
 * Separates queries from commands at the type level for CQRS clarity.
 * Extends CommandInterface for backward compatibility with existing bus.
 */
interface QueryInterface extends CommandInterface
{
}
