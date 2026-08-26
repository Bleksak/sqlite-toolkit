<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class Begin extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public BeginMode $mode,
        public ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        // A transaction name may only follow the TRANSACTION keyword.
        return (
            'BEGIN'
            . (
                $this->mode === BeginMode::Deferred
                    ? ''
                    : ' ' . \strtoupper($this->mode->value)
            )
            . (
                $this->name === null
                    ? ''
                    : ' TRANSACTION ' . $this->name->render($f)
            )
        );
    }
}
