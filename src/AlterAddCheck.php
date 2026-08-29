<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class AlterAddCheck implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public int $actionStart,
        public ?Name $name,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== Token::KIND_LEFT_PAREN) {
            throw ParseError::unexpected($token);
        }

        return new ExpressionOperand(
            new ExpressionStack(
                new AlterCheckHost(
                    $this->context,
                    $this->actionStart,
                    $this->name,
                ),
                $this->context->numbering,
            ),
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
