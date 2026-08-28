<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\Values;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A VALUES query body is complete; a compound operator, the
 * trailing semicolon, or the end of input is expected. VALUES is a
 * query body like a select, so it may stand alone or be any term of a
 * compound chain.
 */
final class ValuesQueryComplete implements StateInterface
{
    public function __construct(
        /** The rows read. */
        public Values $values,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The compound chain this body is a term of, if any. */
        public ?CompoundContext $compound = null,
        /** Where the finished query goes when it is nested. */
        public ?SelectHostInterface $host = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $op = match ($token->kind) {
            TokenKind::Union => CompoundOp::Union,
            TokenKind::Except => CompoundOp::Except,
            TokenKind::Intersect => CompoundOp::Intersect,
            default => null,
        };

        if ($op !== null) {
            return new SelectCompound(
                $this->chain($op, $token),
                $this->numbering,
                $this->host,
                $token->end,
                $op === CompoundOp::Union,
            );
        }

        if ($token->kind === TokenKind::Semicolon && $this->host === null) {
            return new StatementSemicolon($this->select());
        }

        if ($this->host === null) {
            throw StateMachine::unexpected($token);
        }

        return $this->host->completeSelect($this->select())->next(
            $token,
            $temporaryAst,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        if ($this->host === null) {
            return $this->select();
        }

        return $this->host
            ->completeSelect($this->select())
            ->build($temporaryAst);
    }

    /** The chain with this body joined to it. */
    private function chain(CompoundOp $op, Token $token): CompoundContext
    {
        if ($this->compound === null) {
            return new CompoundContext(
                $this->values,
                [],
                $op,
                $this->values->start,
                $token->start,
            );
        }

        return $this->compound->withTerm(
            $this->values,
            $this->end,
        )->withOperator($op, $token->start);
    }

    private function select(): Select
    {
        $compound = $this->compound;

        return new Select(
            ctes: [],
            recursive: false,
            body: $compound === null
                ? $this->values
                : $compound->toCompoundSelect($this->values, $this->end),
            start: $compound->start ?? $this->values->start,
            end: $this->end,
        );
    }
}
