<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateTableOption implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Without) {
            return new CreateTableWithout($this->body, $token->end);
        }

        if ($token->kind->isName() && $token->word() === 'strict') {
            $this->body->options[] = $token->word();

            return new CreateTableOptions($this->body, $token->end);
        }

        throw new ParseError(
            \sprintf('unknown table option: %s', $token->text),
            $token->start,
            $token->text,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
