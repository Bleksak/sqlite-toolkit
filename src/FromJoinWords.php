<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class FromJoinWords implements StateInterface
{
    /**
     * @param list<FromTermContext> $terms
     * @param list<Token> $words
     */
    public function __construct(
        public FromListHostInterface $host,
        public array $terms,
        public ParameterNumbering $numbering,
        public array $words,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Join) {
            return new FromStart(
                $this->host,
                $this->terms,
                $this->numbering,
                new JoinContext(
                    JoinOperator::of($this->words, $token),
                    $this->words[0]->start,
                    JoinOperator::isNatural($this->words),
                ),
                $token->end,
            );
        }

        if (!$token->kind->isJoinKeyword() || \count($this->words) >= 3) {
            throw ParseError::unexpected($token);
        }

        return new self($this->host, $this->terms, $this->numbering, [
            ...$this->words,
            $token,
        ]);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->words[0]->end);
    }
}
