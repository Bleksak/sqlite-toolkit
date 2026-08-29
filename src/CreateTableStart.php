<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateTableStart implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_LEFT_PAREN) {
            return new CreateTableColumns(
                new CreateTableContext($this->context, $token->start),
                $token->end,
            );
        }

        if ($token->kind !== Token::KIND_AS) {
            throw ParseError::unexpected($token);
        }

        return NestedSelect::begin(
            new CreateTableSelectHost($this->context),
            $this->context->numbering,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
