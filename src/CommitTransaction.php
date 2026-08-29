<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Commit;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

final class CommitTransaction extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_SEMICOLON) {
            return $this->semicolon();
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new CommitNamed(
            $this->start,
            $end,
            ExpressionPath::name($kind, $text, $start, $end),
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Commit(name: null, start: $this->start, end: $this->end);
    }
}
