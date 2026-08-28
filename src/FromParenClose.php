<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The join inside a parenthesized from-term has been consumed;
 * its closing parenthesis is expected.
 */
final class FromParenClose implements StateInterface
{
    /**
     * @param list<FromTermContext> $terms
     * @param list<FromTermContext> $inner
     */
    public function __construct(
        /** Where the finished list goes. */
        public FromListHostInterface $host,
        /** The terms completed before this parenthesis. */
        public array $terms,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The join that attaches this term; null for the first. */
        public ?JoinContext $join,
        /** Offset of the opening parenthesis. */
        public int $start,
        /** The terms inside the parenthesis. */
        public array $inner,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return FromSourceComplete::of(
            $this->host,
            $this->terms,
            $this->numbering,
            $this->join,
            FromSourceFactory::parenTerms(
                $this->inner,
                $this->start,
                $token->end,
            ),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->start);
    }
}
