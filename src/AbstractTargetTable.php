<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;

/** @internal */
abstract class AbstractTargetTable implements StateInterface
{
    public function __construct(
        public TargetTableHostInterface $host,
        public TargetTableContext $target,
    ) {}

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->finished()->build();
    }

    final protected function endOfTarget(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return $this->finished()->next($kind, $text, $start, $end);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeTargetTable($this->target);
    }
}
