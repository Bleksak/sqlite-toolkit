<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

final class CreateViewStart implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
        /** @var list<Name> The view column names. */
        public array $columns = [],
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_LEFT_PAREN) {
            return new CreateViewColumns($this->context, $end, $this->columns);
        }

        if ($kind !== Token::KIND_AS) {
            throw ParseError::unexpected($text, $start);
        }

        return NestedSelect::begin(
            new CreateViewHost($this->context, $this->columns),
            $this->context->numbering,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
