<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateTableWithout implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind) || $token->word() !== 'rowid') {
            throw new ParseError(
                \sprintf('unknown table option: %s', $token->text),
                $token->start,
                $token->text,
            );
        }

        $this->body->options[] = 'without rowid';

        return new CreateTableOptions($this->body, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
