<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class InsertTarget implements StateInterface
{
    public function __construct(
        public InsertContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_LEFT_PAREN) {
            return new InsertColumns($this->context, $token->end);
        }

        return match ($token->kind) {
            Token::KIND_VALUES => new ValuesStart(
                new InsertValuesHost($this->context),
                $this->context->numbering,
                $token->start,
                $token->end,
            ),
            Token::KIND_SELECT => NestedSelect::begin(
                new InsertSelectHost($this->context),
                $this->context->numbering,
            )->next($token),
            Token::KIND_DEFAULT => $this->context->inTrigger
                ? throw ParseError::unexpected($token)
                : new InsertDefault($this->context, $token->start),
            default => throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
