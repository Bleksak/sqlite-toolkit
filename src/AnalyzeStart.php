<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Analyze;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AnalyzeStart extends AbstractStatement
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

        return new AnalyzeNamed(
            $this->start,
            $end,
            ExpressionPath::name($kind, $text, $start, $end),
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Analyze(
            name: null,
            db: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
