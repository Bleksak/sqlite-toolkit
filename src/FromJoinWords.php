<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api One or more words of a join operator have been consumed;
 * further words or JOIN itself is expected.
 */
final class FromJoinWords implements StateInterface
{
    /**
     * @param list<FromTermContext> $terms
     * @param list<Token> $words
     */
    public function __construct(
        /** Where the finished list goes. */
        public FromListHostInterface $host,
        /** The terms completed so far. */
        public array $terms,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The join words read so far. */
        public array $words,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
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
            throw StateMachine::unexpected($token);
        }

        return new self($this->host, $this->terms, $this->numbering, [
            ...$this->words,
            $token,
        ]);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->words[0]->end);
    }
}
