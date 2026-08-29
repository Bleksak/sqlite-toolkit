<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class FromName implements StateInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        public FromListHostInterface $host,
        public array $terms,
        public ParameterNumbering $numbering,
        public ?JoinContext $join,
        public Token $name,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Dot) {
            return new FromNameDot(
                $this->host,
                $this->terms,
                $this->numbering,
                $this->join,
                $this->name,
                $token->end,
            );
        }

        if ($token->kind === TokenKind::LeftParen) {
            return FromFunctionHost::begin(
                $this->host,
                $this->terms,
                $this->numbering,
                $this->join,
                $this->name,
                null,
                $token,
            );
        }

        return $this->settled()->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->settled()->build();
    }

    public function settled(): FromSourceComplete
    {
        return FromSourceComplete::of(
            $this->host,
            $this->terms,
            $this->numbering,
            $this->join,
            FromSourceFactory::table($this->name, null),
        );
    }
}
