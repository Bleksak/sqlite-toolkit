<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SetListTupleColumn implements StateInterface
{
    public function __construct(
        public SetListHostInterface $host,
        public ParameterNumbering $numbering,
        public int $end,
        /** @var list<SetItem> The items completed so far. */
        public array $sets,
        public int $itemStart,
        /** @var list<Name> The columns being assigned. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Comma) {
            return new SetListTuple(
                $this->host,
                $this->numbering,
                $token->end,
                $this->sets,
                $this->itemStart,
                $this->columns,
            );
        }

        if ($token->kind !== TokenKind::RightParen) {
            throw ParseError::unexpected($token);
        }

        return new SetListTupleClose(
            $this->host,
            $this->numbering,
            $token->end,
            $this->sets,
            $this->itemStart,
            $this->columns,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
