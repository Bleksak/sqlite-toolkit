<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class DeleteTarget extends AbstractStatement
{
    public function __construct(
        public DeleteContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            Token::KIND_WHERE => DeleteWhereHost::begin(
                $this->context,
                $token->end,
            ),
            Token::KIND_RETURNING => ReturningItemHost::begin(
                new DeleteReturningHost($this->context),
                [],
                $this->context->numbering,
                $token->end,
            ),
            Token::KIND_SEMICOLON => $this->semicolon(),
            default => throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->context->toDelete($this->end);
    }
}
