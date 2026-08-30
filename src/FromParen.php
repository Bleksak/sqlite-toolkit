<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_SELECT) {
            return NestedSelect::begin(
                new FromSubqueryHost(
                    $this->host,
                    $this->terms,
                    $this->numbering,
                    $this->join,
                    $this->start,
                ),
                $this->numbering,
            )->next($kind, $text, $start, $end);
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
        )->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
