<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class FromParen implements StateInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        public FromListHostInterface $host,
        public array $terms,
        public ParameterNumbering $numbering,
        public ?JoinContext $join,
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Select) {
            return NestedSelect::begin(
                new FromSubqueryHost(
                    $this->host,
                    $this->terms,
                    $this->numbering,
                    $this->join,
                    $this->start,
                ),
                $this->numbering,
            )->next($token);
        }

        return new FromStart(
            new FromParenHost(
                $this->host,
                $this->terms,
                $this->numbering,
                $this->join,
                $this->start,
            ),
            [],
            $this->numbering,
            null,
            $this->end,
        )->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
