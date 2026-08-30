<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TargetTableAs implements StateInterface
{
    public function __construct(
        public TargetTableHostInterface $host,
        public TargetTableContext $target,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new TargetTableAliased(
            $this->host,
            $this->target->withAlias(ExpressionPath::name(
                $kind,
                $text,
                $start,
                $end,
            )),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->target->end);
    }
}
