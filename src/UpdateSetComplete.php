<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class UpdateSetComplete extends AbstractStatement
{
    public function __construct(
        public UpdateContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            Token::KIND_FROM => new FromStart(
                new UpdateFromHost($this->context),
                [],
                $this->context->numbering,
                null,
                $token->end,
            ),
            Token::KIND_WHERE => UpdateWhereHost::begin(
                $this->context,
                $token->end,
            ),
            Token::KIND_RETURNING => ReturningItemHost::begin(
                new UpdateReturningHost($this->context),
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
        return $this->context->toUpdate($this->end);
    }
}
