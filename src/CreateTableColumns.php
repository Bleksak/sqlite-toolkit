<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateTableColumns implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $constraint = TableConstraint::next($this->body, $token);

        if ($constraint !== null) {
            return $constraint;
        }

        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new TypeNameStart(
            new CreateTableColumnHost(
                $this->body,
                new ColumnDefContext(
                    ExpressionPath::name($token),
                    $this->body->create->numbering,
                ),
            ),
            new TypeNameContext($token->end, end: $token->end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
