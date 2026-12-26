<?php


namespace Studiobarg\Common\Application\Bus;

interface CommandHandlerInterface
{
    public function handle(CommandInterface $command): mixed;
}
