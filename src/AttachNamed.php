<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Attach;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class AttachNamed extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public AbstractExpr $filename,
        public Name $alias,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_KEY) {
            return AttachKeyHost::begin(
                $this->start,
                $this->filename,
                $this->alias,
                $end,
            );
        }

        if ($kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Attach(
            filename: $this->filename,
            alias: $this->alias,
            key: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
