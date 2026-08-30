<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\StatementInterface;

final class StatementSemicolon implements StatementEndInterface
{
    public function __construct(
        public AbstractAstNode&StatementInterface $statement,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        throw ParseError::unexpected($text, $start);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->statement;
    }
}
