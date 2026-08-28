<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\DoUpdate;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\Upsert;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The SET list of a DO UPDATE has been consumed; its own WHERE,
 * another upsert clause, RETURNING, the trailing semicolon, or the
 * end of input is expected.
 */
final class InsertUpsertSet extends AbstractStatement
{
    /** @param list<SetItem> $sets */
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** The upsert clause read so far. */
        public UpsertContext $upsert,
        /** The SET list of the DO UPDATE. */
        public array $sets,
        /** Offset just after SET. */
        public int $setEnd,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The WHERE of the DO UPDATE, if one was read. */
        public ?AbstractExpr $where = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Where && $this->where === null) {
            return new ExpressionOperand(
                new ExpressionStack($this->context->numbering),
                new UpsertUpdateWhereHost(
                    $this->context,
                    $this->upsert,
                    $this->sets,
                    $this->setEnd,
                ),
                $token->end,
            );
        }

        return $this->done()->next($token, $temporaryAst);
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->done()->statement();
    }

    /** The upsert closed and added to the statement. */
    private function done(): InsertUpsertDone
    {
        $this->context->upserts[] = new Upsert(
            target: $this->upsert->target,
            targetWhere: $this->upsert->targetWhere,
            action: new DoUpdate(
                sets: $this->sets,
                where: $this->where,
                start: $this->setEnd,
                end: $this->end,
            ),
            start: $this->upsert->start,
            end: $this->end,
        );

        return new InsertUpsertDone(
            $this->context,
            $this->upsert->targeted,
            $this->end,
        );
    }
}
