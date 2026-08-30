<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateTableColumns implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $constraint = TableConstraint::next(
            $this->body,
            $kind,
            $text,
            $start,
            $end,
        );

        if ($constraint !== null) {
            return $constraint;
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new TypeNameStart(
            new CreateTableColumnHost(
                $this->body,
                new ColumnDefContext(
                    ExpressionPath::name($kind, $text, $start, $end),
                    $this->body->create->numbering,
                ),
            ),
            new TypeNameContext($end, end: $end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
