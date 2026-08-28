<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A compound operator has been consumed; the query body it joins
 * is expected. Only UNION takes ALL — DISTINCT after it is not
 * accepted.
 */
final class SelectCompound implements StateInterface
{
    public function __construct(
        /** The chain read so far, with this operator pending. */
        public CompoundContext $compound,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** Where the finished chain goes. */
        public ?SelectHostInterface $host,
        /** Offset just after the operator. */
        public int $end,
        /** Whether ALL may still follow, which only UNION allows. */
        public bool $allowsAll = false,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($this->allowsAll && $token->kind === TokenKind::All) {
            return new self(
                $this->compound->withOperator(
                    CompoundOp::UnionAll,
                    $this->compound->opStart,
                ),
                $this->numbering,
                $this->host,
                $token->end,
            );
        }

        if ($token->kind === TokenKind::Values) {
            return ValuesQueryHost::begin(
                $this->numbering,
                $token->start,
                $token->end,
                $this->compound,
                $this->host,
            );
        }

        if ($token->kind !== TokenKind::Select) {
            throw StateMachine::unexpected($token);
        }

        $context = new SelectContext(
            $token->start,
            $this->numbering,
            $this->host,
        );
        $context->compound = $this->compound;

        return new SelectCoreStart($context, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
