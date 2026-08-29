<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\DropConstraintAction;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class AlterDropConstraint implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new AlterComplete(
            $this->context,
            $token->end,
            new DropConstraintAction(
                name: ExpressionPath::name($token),
                start: $this->end,
                end: $token->end,
            ),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
