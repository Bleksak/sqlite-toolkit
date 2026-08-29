<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateViewColumns implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
        /** @var list<Name> The view column names. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new CreateViewColumn($this->context, $token->end, [
            ...$this->columns,
            ExpressionPath::name($token),
        ]);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
