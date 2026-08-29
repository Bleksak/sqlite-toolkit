<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

final class CreateTemp implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_VIRTUAL) {
            return new CreateVirtual($this->context, $end);
        }

        return CreateObject::of(
            $this->context,
            $kind,
            $text,
            $start,
            $end,
            temporary: true,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
