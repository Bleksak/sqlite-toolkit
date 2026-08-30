<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateStart implements StateInterface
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
        if ($kind === Token::KIND_TEMP) {
            $this->context->temp = true;

            return new CreateTemp($this->context, $end);
        }

        if ($kind === Token::KIND_UNIQUE) {
            $this->context->unique = true;

            return new CreateUnique($this->context, $end);
        }

        if ($kind === Token::KIND_VIRTUAL) {
            return new CreateVirtual($this->context, $end);
        }

        return CreateObject::of($this->context, $kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
