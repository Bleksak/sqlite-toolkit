<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\AddCheckAction;
use Bleksak\SqliteParser\Ast\AddColumnAction;
use Bleksak\SqliteParser\Ast\AlterColumnNullAction;
use Bleksak\SqliteParser\Ast\AlterTable;
use Bleksak\SqliteParser\Ast\Analyze;
use Bleksak\SqliteParser\Ast\AsSelectBody;
use Bleksak\SqliteParser\Ast\Attach;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\BetweenExpr;
use Bleksak\SqliteParser\Ast\BinaryExpr;
use Bleksak\SqliteParser\Ast\BlobLiteral;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\CaseExpr;
use Bleksak\SqliteParser\Ast\Cast;
use Bleksak\SqliteParser\Ast\CheckConstraint;
use Bleksak\SqliteParser\Ast\CheckTableConstraint;
use Bleksak\SqliteParser\Ast\CollateConstraint;
use Bleksak\SqliteParser\Ast\CollateExpr;
use Bleksak\SqliteParser\Ast\ColumnConstraintInterface;
use Bleksak\SqliteParser\Ast\ColumnDef;
use Bleksak\SqliteParser\Ast\ColumnListBody;
use Bleksak\SqliteParser\Ast\Commit;
use Bleksak\SqliteParser\Ast\CompoundSelect;
use Bleksak\SqliteParser\Ast\CompoundTerm;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\ConstraintNamed;
use Bleksak\SqliteParser\Ast\ConstraintNamedTable;
use Bleksak\SqliteParser\Ast\CreateIndex;
use Bleksak\SqliteParser\Ast\CreateTable;
use Bleksak\SqliteParser\Ast\CreateTrigger;
use Bleksak\SqliteParser\Ast\CreateView;
use Bleksak\SqliteParser\Ast\CreateVirtualTable;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\CurrentTime;
use Bleksak\SqliteParser\Ast\DefaultConstraint;
use Bleksak\SqliteParser\Ast\DefaultValues;
use Bleksak\SqliteParser\Ast\Delete;
use Bleksak\SqliteParser\Ast\Detach;
use Bleksak\SqliteParser\Ast\DoNothing;
use Bleksak\SqliteParser\Ast\DotPath;
use Bleksak\SqliteParser\Ast\DoUpdate;
use Bleksak\SqliteParser\Ast\Drop;
use Bleksak\SqliteParser\Ast\DropColumnAction;
use Bleksak\SqliteParser\Ast\DropConstraintAction;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Ast\Enum\CurrentTimeKind;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\Exists;
use Bleksak\SqliteParser\Ast\Explain;
use Bleksak\SqliteParser\Ast\FloatLiteral;
use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Ast\ForeignKeyColumnConstraint;
use Bleksak\SqliteParser\Ast\ForeignKeyTableConstraint;
use Bleksak\SqliteParser\Ast\Frame;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\GeneratedColumnConstraint;
use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InList;
use Bleksak\SqliteParser\Ast\InRhsInterface;
use Bleksak\SqliteParser\Ast\InSelect;
use Bleksak\SqliteParser\Ast\Insert;
use Bleksak\SqliteParser\Ast\InTable;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\IsExpr;
use Bleksak\SqliteParser\Ast\Join;
use Bleksak\SqliteParser\Ast\LikeExpr;
use Bleksak\SqliteParser\Ast\Limit;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\NotNullConstraint;
use Bleksak\SqliteParser\Ast\NullConstraint;
use Bleksak\SqliteParser\Ast\NullLiteral;
use Bleksak\SqliteParser\Ast\Parameter;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\PrimaryKeyConstraint;
use Bleksak\SqliteParser\Ast\PrimaryKeyTableConstraint;
use Bleksak\SqliteParser\Ast\Reindex;
use Bleksak\SqliteParser\Ast\ReleaseSavepoint;
use Bleksak\SqliteParser\Ast\RenameColumnAction;
use Bleksak\SqliteParser\Ast\RenameTableAction;
use Bleksak\SqliteParser\Ast\Rollback;
use Bleksak\SqliteParser\Ast\RollbackTo;
use Bleksak\SqliteParser\Ast\Savepoint;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SelectOpInterface;
use Bleksak\SqliteParser\Ast\SelectSource;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\StringLiteral;
use Bleksak\SqliteParser\Ast\Subquery;
use Bleksak\SqliteParser\Ast\TableConstraintInterface;
use Bleksak\SqliteParser\Ast\TriggerEvent;
use Bleksak\SqliteParser\Ast\TypeName;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Ast\UniqueConstraint;
use Bleksak\SqliteParser\Ast\UniqueTableConstraint;
use Bleksak\SqliteParser\Ast\Update;
use Bleksak\SqliteParser\Ast\Upsert;
use Bleksak\SqliteParser\Ast\Vacuum;
use Bleksak\SqliteParser\Ast\Values;
use Bleksak\SqliteParser\Ast\ValuesSource;
use Bleksak\SqliteParser\Ast\Vector;
use Bleksak\SqliteParser\Ast\When;
use Bleksak\SqliteParser\Ast\WindowDefn;
use Bleksak\SqliteParser\Ast\WindowRef;
use Bleksak\SqliteParser\Ast\WindowSpec;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\Token\AbortToken;
use Bleksak\SqliteParser\Lexer\Token\AbstractKeywordToken;
use Bleksak\SqliteParser\Lexer\Token\AbstractToken;
use Bleksak\SqliteParser\Lexer\Token\ActionToken;
use Bleksak\SqliteParser\Lexer\Token\AddToken;
use Bleksak\SqliteParser\Lexer\Token\AfterToken;
use Bleksak\SqliteParser\Lexer\Token\AllToken;
use Bleksak\SqliteParser\Lexer\Token\AlterToken;
use Bleksak\SqliteParser\Lexer\Token\AlwaysToken;
use Bleksak\SqliteParser\Lexer\Token\AnalyzeToken;
use Bleksak\SqliteParser\Lexer\Token\AndToken;
use Bleksak\SqliteParser\Lexer\Token\AscToken;
use Bleksak\SqliteParser\Lexer\Token\AsToken;
use Bleksak\SqliteParser\Lexer\Token\AttachToken;
use Bleksak\SqliteParser\Lexer\Token\AutoincrementToken;
use Bleksak\SqliteParser\Lexer\Token\BackquotedToken;
use Bleksak\SqliteParser\Lexer\Token\BeforeToken;
use Bleksak\SqliteParser\Lexer\Token\BeginToken;
use Bleksak\SqliteParser\Lexer\Token\BetweenToken;
use Bleksak\SqliteParser\Lexer\Token\BitAndToken;
use Bleksak\SqliteParser\Lexer\Token\BitNotToken;
use Bleksak\SqliteParser\Lexer\Token\BitOrToken;
use Bleksak\SqliteParser\Lexer\Token\BlobToken;
use Bleksak\SqliteParser\Lexer\Token\BracketToken;
use Bleksak\SqliteParser\Lexer\Token\ByToken;
use Bleksak\SqliteParser\Lexer\Token\CascadeToken;
use Bleksak\SqliteParser\Lexer\Token\CaseToken;
use Bleksak\SqliteParser\Lexer\Token\CastToken;
use Bleksak\SqliteParser\Lexer\Token\CheckToken;
use Bleksak\SqliteParser\Lexer\Token\CollateToken;
use Bleksak\SqliteParser\Lexer\Token\ColumnToken;
use Bleksak\SqliteParser\Lexer\Token\CommaToken;
use Bleksak\SqliteParser\Lexer\Token\CommitToken;
use Bleksak\SqliteParser\Lexer\Token\ConcatToken;
use Bleksak\SqliteParser\Lexer\Token\ConflictToken;
use Bleksak\SqliteParser\Lexer\Token\ConstraintToken;
use Bleksak\SqliteParser\Lexer\Token\CreateToken;
use Bleksak\SqliteParser\Lexer\Token\CurrentTimeKeywordToken;
use Bleksak\SqliteParser\Lexer\Token\CurrentToken;
use Bleksak\SqliteParser\Lexer\Token\DatabaseToken;
use Bleksak\SqliteParser\Lexer\Token\DefaultToken;
use Bleksak\SqliteParser\Lexer\Token\DeferrableToken;
use Bleksak\SqliteParser\Lexer\Token\DeferredToken;
use Bleksak\SqliteParser\Lexer\Token\DeleteToken;
use Bleksak\SqliteParser\Lexer\Token\DescToken;
use Bleksak\SqliteParser\Lexer\Token\DetachToken;
use Bleksak\SqliteParser\Lexer\Token\DistinctToken;
use Bleksak\SqliteParser\Lexer\Token\DoToken;
use Bleksak\SqliteParser\Lexer\Token\DotToken;
use Bleksak\SqliteParser\Lexer\Token\DoubleQuotedToken;
use Bleksak\SqliteParser\Lexer\Token\DropToken;
use Bleksak\SqliteParser\Lexer\Token\EachToken;
use Bleksak\SqliteParser\Lexer\Token\ElseToken;
use Bleksak\SqliteParser\Lexer\Token\EndToken;
use Bleksak\SqliteParser\Lexer\Token\EqualToken;
use Bleksak\SqliteParser\Lexer\Token\EscapeToken;
use Bleksak\SqliteParser\Lexer\Token\ExceptToken;
use Bleksak\SqliteParser\Lexer\Token\ExcludeToken;
use Bleksak\SqliteParser\Lexer\Token\ExclusiveToken;
use Bleksak\SqliteParser\Lexer\Token\ExistsToken;
use Bleksak\SqliteParser\Lexer\Token\ExplainToken;
use Bleksak\SqliteParser\Lexer\Token\FailToken;
use Bleksak\SqliteParser\Lexer\Token\FilterToken;
use Bleksak\SqliteParser\Lexer\Token\FirstToken;
use Bleksak\SqliteParser\Lexer\Token\FollowingToken;
use Bleksak\SqliteParser\Lexer\Token\ForeignToken;
use Bleksak\SqliteParser\Lexer\Token\ForToken;
use Bleksak\SqliteParser\Lexer\Token\FromToken;
use Bleksak\SqliteParser\Lexer\Token\GeneratedToken;
use Bleksak\SqliteParser\Lexer\Token\GreaterEqualToken;
use Bleksak\SqliteParser\Lexer\Token\GreaterThanToken;
use Bleksak\SqliteParser\Lexer\Token\GroupsToken;
use Bleksak\SqliteParser\Lexer\Token\GroupToken;
use Bleksak\SqliteParser\Lexer\Token\HavingToken;
use Bleksak\SqliteParser\Lexer\Token\IdentifierToken;
use Bleksak\SqliteParser\Lexer\Token\IfToken;
use Bleksak\SqliteParser\Lexer\Token\IgnoreToken;
use Bleksak\SqliteParser\Lexer\Token\ImmediateToken;
use Bleksak\SqliteParser\Lexer\Token\IndexedToken;
use Bleksak\SqliteParser\Lexer\Token\IndexToken;
use Bleksak\SqliteParser\Lexer\Token\InitiallyToken;
use Bleksak\SqliteParser\Lexer\Token\InsertToken;
use Bleksak\SqliteParser\Lexer\Token\InsteadToken;
use Bleksak\SqliteParser\Lexer\Token\IntegerToken;
use Bleksak\SqliteParser\Lexer\Token\IntersectToken;
use Bleksak\SqliteParser\Lexer\Token\InToken;
use Bleksak\SqliteParser\Lexer\Token\IntoToken;
use Bleksak\SqliteParser\Lexer\Token\IsnullToken;
use Bleksak\SqliteParser\Lexer\Token\IsToken;
use Bleksak\SqliteParser\Lexer\Token\JoinKeywordToken;
use Bleksak\SqliteParser\Lexer\Token\JoinToken;
use Bleksak\SqliteParser\Lexer\Token\KeyToken;
use Bleksak\SqliteParser\Lexer\Token\LastToken;
use Bleksak\SqliteParser\Lexer\Token\LeftParenToken;
use Bleksak\SqliteParser\Lexer\Token\LeftShiftToken;
use Bleksak\SqliteParser\Lexer\Token\LessEqualToken;
use Bleksak\SqliteParser\Lexer\Token\LessThanToken;
use Bleksak\SqliteParser\Lexer\Token\LikeKeywordToken;
use Bleksak\SqliteParser\Lexer\Token\LimitToken;
use Bleksak\SqliteParser\Lexer\Token\MatchToken;
use Bleksak\SqliteParser\Lexer\Token\MaterializedToken;
use Bleksak\SqliteParser\Lexer\Token\MinusToken;
use Bleksak\SqliteParser\Lexer\Token\NotEqualToken;
use Bleksak\SqliteParser\Lexer\Token\NothingToken;
use Bleksak\SqliteParser\Lexer\Token\NotnullToken;
use Bleksak\SqliteParser\Lexer\Token\NoToken;
use Bleksak\SqliteParser\Lexer\Token\NotToken;
use Bleksak\SqliteParser\Lexer\Token\NullsToken;
use Bleksak\SqliteParser\Lexer\Token\NullToken;
use Bleksak\SqliteParser\Lexer\Token\NumberWithSeparatorsToken;
use Bleksak\SqliteParser\Lexer\Token\OffsetToken;
use Bleksak\SqliteParser\Lexer\Token\OfToken;
use Bleksak\SqliteParser\Lexer\Token\OnToken;
use Bleksak\SqliteParser\Lexer\Token\OrderToken;
use Bleksak\SqliteParser\Lexer\Token\OrToken;
use Bleksak\SqliteParser\Lexer\Token\OthersToken;
use Bleksak\SqliteParser\Lexer\Token\OverToken;
use Bleksak\SqliteParser\Lexer\Token\PartitionToken;
use Bleksak\SqliteParser\Lexer\Token\PercentToken;
use Bleksak\SqliteParser\Lexer\Token\PlanToken;
use Bleksak\SqliteParser\Lexer\Token\PlusToken;
use Bleksak\SqliteParser\Lexer\Token\PointerToken;
use Bleksak\SqliteParser\Lexer\Token\PragmaToken;
use Bleksak\SqliteParser\Lexer\Token\PrecedingToken;
use Bleksak\SqliteParser\Lexer\Token\PrimaryToken;
use Bleksak\SqliteParser\Lexer\Token\QueryToken;
use Bleksak\SqliteParser\Lexer\Token\RaiseToken;
use Bleksak\SqliteParser\Lexer\Token\RangeToken;
use Bleksak\SqliteParser\Lexer\Token\RealToken;
use Bleksak\SqliteParser\Lexer\Token\RecursiveToken;
use Bleksak\SqliteParser\Lexer\Token\ReferencesToken;
use Bleksak\SqliteParser\Lexer\Token\ReindexToken;
use Bleksak\SqliteParser\Lexer\Token\ReleaseToken;
use Bleksak\SqliteParser\Lexer\Token\RenameToken;
use Bleksak\SqliteParser\Lexer\Token\ReplaceToken;
use Bleksak\SqliteParser\Lexer\Token\RestrictToken;
use Bleksak\SqliteParser\Lexer\Token\ReturningToken;
use Bleksak\SqliteParser\Lexer\Token\RightParenToken;
use Bleksak\SqliteParser\Lexer\Token\RightShiftToken;
use Bleksak\SqliteParser\Lexer\Token\RollbackToken;
use Bleksak\SqliteParser\Lexer\Token\RowsToken;
use Bleksak\SqliteParser\Lexer\Token\RowToken;
use Bleksak\SqliteParser\Lexer\Token\SavepointToken;
use Bleksak\SqliteParser\Lexer\Token\SelectToken;
use Bleksak\SqliteParser\Lexer\Token\SemicolonToken;
use Bleksak\SqliteParser\Lexer\Token\SetToken;
use Bleksak\SqliteParser\Lexer\Token\SlashToken;
use Bleksak\SqliteParser\Lexer\Token\StarToken;
use Bleksak\SqliteParser\Lexer\Token\StringToken;
use Bleksak\SqliteParser\Lexer\Token\TableToken;
use Bleksak\SqliteParser\Lexer\Token\TempToken;
use Bleksak\SqliteParser\Lexer\Token\ThenToken;
use Bleksak\SqliteParser\Lexer\Token\TiesToken;
use Bleksak\SqliteParser\Lexer\Token\ToToken;
use Bleksak\SqliteParser\Lexer\Token\TransactionToken;
use Bleksak\SqliteParser\Lexer\Token\TriggerToken;
use Bleksak\SqliteParser\Lexer\Token\UnboundedToken;
use Bleksak\SqliteParser\Lexer\Token\UnionToken;
use Bleksak\SqliteParser\Lexer\Token\UniqueToken;
use Bleksak\SqliteParser\Lexer\Token\UpdateToken;
use Bleksak\SqliteParser\Lexer\Token\UsingToken;
use Bleksak\SqliteParser\Lexer\Token\VacuumToken;
use Bleksak\SqliteParser\Lexer\Token\ValuesToken;
use Bleksak\SqliteParser\Lexer\Token\VariableToken;
use Bleksak\SqliteParser\Lexer\Token\ViewToken;
use Bleksak\SqliteParser\Lexer\Token\VirtualToken;
use Bleksak\SqliteParser\Lexer\Token\WhenToken;
use Bleksak\SqliteParser\Lexer\Token\WhereToken;
use Bleksak\SqliteParser\Lexer\Token\WindowToken;
use Bleksak\SqliteParser\Lexer\Token\WithoutToken;
use Bleksak\SqliteParser\Lexer\Token\WithToken;

final class Parser
{
    /** @var list<AbstractToken> */
    private array $tokens = [];

    private int $pos = 0;

    private string $sql = '';

    /** @var list<Parameter> */
    private array $seenParameters = [];

    /**
     * Named parameters by prefix.name, for first-appearance dedupe.
     *
     * @var array<string, Parameter>
     */
    private array $parameterMap = [];

    /**
     * Parses a single command. The trailing semicolon is optional and is
     * synthesized at EOF.
     *
     * @throws ParseError
     */
    public function parseStatement(string $sql): StatementInterface
    {
        $this->reset($sql);

        $statement = $this->parseStatementCore();

        if ($this->peek() instanceof SemicolonToken) {
            $this->advance();
        }

        $this->expectEof();

        return $statement;
    }

    /**
     * Parses a script of semicolon-separated statements.
     *
     * @return list<StatementInterface>
     *
     * @throws ParseError
     */
    public function parseScript(string $sql): array
    {
        $this->reset($sql);

        $statements = [];

        while ($this->peek() !== null) {
            if ($this->peek() instanceof SemicolonToken) {
                $this->advance();
                continue;
            }

            $statements[] = $this->parseStatementCore();

            if ($this->peek() instanceof SemicolonToken) {
                $this->advance();
            }
        }

        return $statements;
    }

    /**
     * @return list<Parameter>
     */
    public function getParameters(): array
    {
        return $this->seenParameters;
    }

    private function reset(string $sql): void
    {
        $this->tokens = \iterator_to_array(new Lexer($sql)->tokens(), false);
        $this->pos = 0;
        $this->sql = $sql;
        $this->seenParameters = [];
        $this->parameterMap = [];
    }

    /**
     * @throws ParseError
     */
    private function parseStatementCore(): StatementInterface
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if ($token instanceof ExplainToken) {
            return $this->parseExplain();
        }

        return $this->parseCmd();
    }

    /**
     * Parses one statement form after any EXPLAIN prefix.
     *
     * @throws ParseError
     */
    private function parseCmd(): StatementInterface
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        $spanStart = $token;

        if ($token instanceof BeginToken) {
            return $this->parseBegin($spanStart);
        }

        if ($token instanceof CommitToken || $token instanceof EndToken) {
            return $this->parseCommit($spanStart);
        }

        if ($token instanceof RollbackToken) {
            return $this->parseRollback($spanStart);
        }

        if ($token instanceof SavepointToken) {
            return $this->parseSavepoint($spanStart);
        }

        if ($token instanceof ReleaseToken) {
            return $this->parseRelease($spanStart);
        }

        if ($token instanceof AttachToken) {
            return $this->parseAttach($spanStart);
        }

        if ($token instanceof DetachToken) {
            return $this->parseDetach($spanStart);
        }

        if ($token instanceof PragmaToken) {
            return $this->parsePragma($spanStart);
        }

        if ($token instanceof VacuumToken) {
            return $this->parseVacuum($spanStart);
        }

        if ($token instanceof ReindexToken) {
            return $this->parseReindex($spanStart);
        }

        if ($token instanceof AnalyzeToken) {
            return $this->parseAnalyze($spanStart);
        }

        if ($token instanceof CreateToken) {
            return $this->parseCreate($spanStart);
        }

        if ($token instanceof DropToken) {
            return $this->parseDrop($spanStart);
        }

        if ($token instanceof AlterToken) {
            return $this->parseAlterTable($spanStart);
        }

        $ctes = [];
        $recursive = false;

        if ($token instanceof WithToken) {
            $this->advance();
            [$ctes, $recursive] = $this->parseCtes();
            $token = $this->peek();
        }

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if ($token instanceof InsertToken || $token instanceof ReplaceToken) {
            return $this->parseInsert($ctes, $spanStart);
        }

        if ($token instanceof UpdateToken) {
            return $this->parseUpdate($ctes, $spanStart);
        }

        if ($token instanceof DeleteToken) {
            return $this->parseDelete($ctes, $spanStart);
        }

        return $this->parseSelectCore($ctes, $recursive, $spanStart);
    }

    /**
     * @param list<Cte> $ctes
     */
    private function parseInsert(array $ctes, AbstractToken $startTok): Insert
    {
        $keyword = $this->advance();

        if ($keyword instanceof ReplaceToken) {
            $policy = new ConflictPolicy(
                kind: ConflictPolicyKind::Replace,
                start: $keyword->start,
                end: $keyword->end,
            );
        } else {
            $policy = $this->parseOrConflict();
        }

        $this->expect(IntoToken::class);

        [$table, $db, $alias] = $this->parseXFullname();

        $columns = [];

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();
            $columns = [$this->parseName()];

            while ($this->peek() instanceof CommaToken) {
                $this->advance();
                $columns[] = $this->parseName();
            }

            $this->expect(RightParenToken::class);
        }

        $sourceTok = $this->peek();

        if (
            $sourceTok instanceof DefaultToken
            && $this->peekAt(1) instanceof ValuesToken
        ) {
            $this->advance();
            $valuesTok = $this->advance();
            $source = new DefaultValues(
                start: $sourceTok->start,
                end: $valuesTok->end,
            );
        } elseif ($sourceTok instanceof ValuesToken) {
            $values = $this->parseValues();
            $source = new ValuesSource(
                rows: $values->rows,
                start: $values->start,
                end: $values->end,
            );
        } else {
            $select = $this->parseSelect();
            $source = new SelectSource(
                select: $select,
                start: $select->start,
                end: $select->end,
            );
        }

        $upserts = [];

        while ($this->peek() instanceof OnToken) {
            $upserts[] = $this->parseUpsert();
        }

        $returning = $this->parseReturning();
        $end = $source->end;

        if ($upserts !== []) {
            $end = $upserts[\count($upserts) - 1]->end;
        }

        if ($returning !== []) {
            $end = $returning[\count($returning) - 1]->end;
        }

        return new Insert(
            ctes: $ctes,
            table: $table,
            db: $db,
            alias: $alias,
            policy: $policy,
            columns: $columns,
            source: $source,
            upserts: $upserts,
            returning: $returning,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseUpsert(): Upsert
    {
        $on = $this->expect(OnToken::class);
        $this->expect(ConflictToken::class);

        $target = [];
        $targetWhere = null;

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();
            $target = $this->parseSortItems();
            $this->expect(RightParenToken::class);
        }

        if ($this->peek() instanceof WhereToken) {
            $this->advance();
            $targetWhere = $this->parseExpr();
        }

        $do = $this->expect(DoToken::class);

        if ($this->peek() instanceof NothingToken) {
            $nothing = $this->advance();
            $action = new DoNothing(start: $do->start, end: $nothing->end);
        } else {
            $this->expect(UpdateToken::class);
            $this->expect(SetToken::class);
            $sets = $this->parseSetItems();
            $where = null;

            if ($this->peek() instanceof WhereToken) {
                $this->advance();
                $where = $this->parseExpr();
            }

            $endTok = $where ?? $sets[\count($sets) - 1];
            $action = new DoUpdate(
                sets: $sets,
                where: $where,
                start: $do->start,
                end: $endTok->end,
            );
        }

        return new Upsert(
            target: $target,
            targetWhere: $targetWhere,
            action: $action,
            start: $on->start,
            end: $action->end,
        );
    }

    /**
     * @param list<Cte> $ctes
     */
    private function parseUpdate(array $ctes, AbstractToken $startTok): Update
    {
        $this->advance(); // UPDATE
        $policy = $this->parseOrConflict();
        [$table, $db, $alias] = $this->parseXFullname();
        $indexHint = $this->parseIndexHint();
        $this->expect(SetToken::class);
        $sets = $this->parseSetItems();
        $from = $this->parseFrom();
        $where = null;

        if ($this->peek() instanceof WhereToken) {
            $this->advance();
            $where = $this->parseExpr();
        }

        $returning = $this->parseReturning();

        $end = $sets[\count($sets) - 1]->end;

        if ($from !== []) {
            $end = $from[\count($from) - 1]->end;
        }

        if ($where !== null) {
            $end = $where->end;
        }

        if ($returning !== []) {
            $end = $returning[\count($returning) - 1]->end;
        }

        return new Update(
            ctes: $ctes,
            table: $table,
            db: $db,
            alias: $alias,
            policy: $policy,
            indexHint: $indexHint,
            sets: $sets,
            from: $from,
            where: $where,
            returning: $returning,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * @param list<Cte> $ctes
     */
    private function parseDelete(array $ctes, AbstractToken $startTok): Delete
    {
        $this->advance(); // DELETE
        $this->expect(FromToken::class);
        [$table, $db, $alias] = $this->parseXFullname();
        $indexHint = $this->parseIndexHint();
        $where = null;

        if ($this->peek() instanceof WhereToken) {
            $this->advance();
            $where = $this->parseExpr();
        }

        $returning = $this->parseReturning();

        $end = ($alias ?? $table)->end;

        if ($indexHint !== null) {
            $end = $indexHint->end;
        }

        if ($where !== null) {
            $end = $where->end;
        }

        if ($returning !== []) {
            $end = $returning[\count($returning) - 1]->end;
        }

        return new Delete(
            ctes: $ctes,
            table: $table,
            db: $db,
            alias: $alias,
            indexHint: $indexHint,
            where: $where,
            returning: $returning,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses a CREATE statement.
     *
     * @throws ParseError
     */
    private function parseCreate(AbstractToken $startTok): StatementInterface
    {
        $this->advance(); // CREATE

        $temp = $this->peek() instanceof TempToken;

        if ($temp) {
            $this->advance();
        }

        $unique = false;

        if ($this->peek() instanceof UniqueToken) {
            $this->advance();
            $unique = true;
        }

        if ($this->peek() instanceof TableToken) {
            return $this->parseCreateTable($temp, $startTok);
        }

        if ($this->peek() instanceof VirtualToken) {
            return $this->parseCreateVirtualTable($temp, $startTok);
        }

        if ($this->peek() instanceof IndexToken) {
            if ($temp) {
                throw $this->error('INDEX cannot be TEMP', $this->peek());
            }

            return $this->parseCreateIndex($unique, $startTok);
        }

        if ($this->peek() instanceof ViewToken) {
            return $this->parseCreateView($temp, $startTok);
        }

        if ($this->peek() instanceof TriggerToken) {
            return $this->parseCreateTrigger($temp, $startTok);
        }

        throw $this->error(
            'expected TABLE, VIRTUAL TABLE, INDEX, VIEW, or TRIGGER after CREATE',
            $this->peek(),
        );
    }

    /**
     * Parses `VIEW [IF NOT EXISTS] fullname [LP nm {COMMA nm} RP] AS select`.
     * Column names are bare names; COLLATE / ASC / DESC are rejected.
     *
     * @throws ParseError
     */
    private function parseCreateView(
        bool $temp,
        AbstractToken $startTok,
    ): CreateView {
        $this->advance(); // VIEW

        $ifNotExists = false;

        if ($this->peek() instanceof IfToken) {
            $this->advance();
            $this->expect(NotToken::class);
            $this->expect(ExistsToken::class);
            $ifNotExists = true;
        }

        $name = $this->parseName();
        $db = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        }

        $columns = [];

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();
            $columns = [];

            while (true) {
                $columns[] = $this->parseName();

                if (!$this->peek() instanceof CommaToken) {
                    break;
                }

                $this->advance();
            }

            $this->expect(RightParenToken::class);
        }

        $this->expect(AsToken::class);

        $select = $this->parseSelect();

        return new CreateView(
            db: $db,
            name: $name,
            temp: $temp,
            ifNotExists: $ifNotExists,
            columns: $columns,
            select: $select,
            start: $startTok->start,
            end: $select->end,
        );
    }

    /**
     * Parses
     * `TRIGGER [IF NOT EXISTS] fullname [BEFORE | AFTER | INSTEAD OF]
     * trigger-event ON fullname [FOR EACH ROW] [WHEN expr]
     * BEGIN trigger-statement SEMI {trigger-statement SEMI} END`.
     * Body statements are restricted (see parseTriggerStatement).
     *
     * @throws ParseError
     */
    private function parseCreateTrigger(
        bool $temp,
        AbstractToken $startTok,
    ): CreateTrigger {
        $this->advance(); // TRIGGER

        $ifNotExists = false;

        if ($this->peek() instanceof IfToken) {
            $this->advance();
            $this->expect(NotToken::class);
            $this->expect(ExistsToken::class);
            $ifNotExists = true;
        }

        $name = $this->parseName();
        $db = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        }

        $timing = null;

        if ($this->peek() instanceof BeforeToken) {
            $this->advance();
            $timing = TriggerTiming::Before;
        } elseif ($this->peek() instanceof AfterToken) {
            $this->advance();
            $timing = TriggerTiming::After;
        } elseif ($this->peek() instanceof InsteadToken) {
            $this->advance();
            $this->expect(OfToken::class);
            $timing = TriggerTiming::InsteadOf;
        }

        $eventTok = $this->peek();

        if ($eventTok === null) {
            throw $this->error('unexpected end of input');
        }

        if ($eventTok instanceof InsertToken) {
            $this->advance();
            $event = new TriggerEvent(
                kind: TriggerEventKind::Insert,
                columns: [],
                start: $eventTok->start,
                end: $eventTok->end,
            );
        } elseif ($eventTok instanceof DeleteToken) {
            $this->advance();
            $event = new TriggerEvent(
                kind: TriggerEventKind::Delete,
                columns: [],
                start: $eventTok->start,
                end: $eventTok->end,
            );
        } elseif ($eventTok instanceof UpdateToken) {
            $this->advance();
            $columns = [];
            $end = $eventTok->end;

            if ($this->peek() instanceof OfToken) {
                $this->advance();
                $columns = [$this->parseName()];

                while ($this->peek() instanceof CommaToken) {
                    $this->advance();
                    $columns[] = $this->parseName();
                }

                $end = $columns[\count($columns) - 1]->end;
            }

            $event = new TriggerEvent(
                kind: TriggerEventKind::Update,
                columns: $columns,
                start: $eventTok->start,
                end: $end,
            );
        } else {
            throw $this->error(
                'expected INSERT, DELETE, or UPDATE for the trigger event',
                $eventTok,
            );
        }

        $this->expect(OnToken::class);

        $onTable = $this->parseName();
        $onTableDb = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $onTableDb = $onTable;
            $onTable = $this->parseName();
        }

        $forEachRow = true;

        if ($this->peek() instanceof ForToken) {
            $this->advance();
            $this->expect(EachToken::class);
            $this->expect(RowToken::class);
        }

        $when = null;

        if ($this->peek() instanceof WhenToken) {
            $this->advance();
            $when = $this->parseExpr();
        }

        $this->expect(BeginToken::class);

        $body = [];

        while (!$this->peek() instanceof EndToken) {
            $body[] = $this->parseTriggerStatement();
            $this->expect(SemicolonToken::class);
        }

        $endTok = $this->advance(); // END

        if ($body === []) {
            throw $this->error(
                'expected at least one statement in the trigger body',
                $endTok,
            );
        }

        return new CreateTrigger(
            db: $db,
            name: $name,
            temp: $temp,
            ifNotExists: $ifNotExists,
            timing: $timing,
            event: $event,
            onTable: $onTable,
            onTableDb: $onTableDb,
            forEachRow: $forEachRow,
            when: $when,
            body: $body,
            start: $startTok->start,
            end: $endTok->end,
        );
    }

    /**
     * Parses one restricted statement inside a trigger body:
     * UPDATE, INSERT, DELETE, or SELECT.
     *
     * @throws ParseError
     */
    private function parseTriggerStatement(): StatementInterface
    {
        $token = $this->peek();

        if ($token instanceof UpdateToken) {
            return $this->parseTriggerUpdate();
        }

        if ($token instanceof InsertToken) {
            return $this->parseTriggerInsert();
        }

        if ($token instanceof DeleteToken) {
            return $this->parseTriggerDelete();
        }

        return $this->parseSelect();
    }

    /**
     * Trigger bodies reject `INDEXED BY` / `NOT INDEXED` (reference:
     * "the INDEXED BY clause is not allowed on UPDATE or DELETE
     * statements in triggers").
     *
     * @throws ParseError
     */
    private function rejectTriggerIndexHint(): void
    {
        $token = $this->peek();

        if (
            $token instanceof IndexedToken
            || $token instanceof NotToken
            && $this->peekAt(1) instanceof IndexedToken
        ) {
            throw $this->error(
                'INDEXED BY is not allowed in a trigger body',
                $token,
            );
        }
    }

    /**
     * Parses `UPDATE [or-conflict] nm SET set-list [FROM seltab] [WHERE expr]`
     * for a trigger body: no alias, no index hint, no RETURNING.
     *
     * @throws ParseError
     */
    private function parseTriggerUpdate(): Update
    {
        $startTok = $this->advance(); // UPDATE
        $policy = $this->parseOrConflict();
        $table = $this->parseName();
        $this->rejectTriggerIndexHint();
        $this->expect(SetToken::class);
        $sets = $this->parseSetItems();
        $from = $this->parseFrom();
        $where = null;

        if ($this->peek() instanceof WhereToken) {
            $this->advance();
            $where = $this->parseExpr();
        }

        $end = $sets[\count($sets) - 1]->end;

        if ($from !== []) {
            $end = $from[\count($from) - 1]->end;
        }

        if ($where !== null) {
            $end = $where->end;
        }

        return new Update(
            ctes: [],
            table: $table,
            db: null,
            alias: null,
            policy: $policy,
            indexHint: null,
            sets: $sets,
            from: $from,
            where: $where,
            returning: [],
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `INSERT [or-conflict] INTO nm [LP nm {COMMA nm} RP] select upsert`
     * for a trigger body: unqualified table, select/VALUES source only
     * (DEFAULT VALUES is a syntax error), no RETURNING.
     *
     * @throws ParseError
     */
    private function parseTriggerInsert(): Insert
    {
        $startTok = $this->advance(); // INSERT
        $policy = $this->parseOrConflict();
        $this->expect(IntoToken::class);
        $table = $this->parseName();

        $columns = [];

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();
            $columns = [$this->parseName()];

            while ($this->peek() instanceof CommaToken) {
                $this->advance();
                $columns[] = $this->parseName();
            }

            $this->expect(RightParenToken::class);
        }

        if ($this->peek() instanceof ValuesToken) {
            $values = $this->parseValues();
            $source = new ValuesSource(
                rows: $values->rows,
                start: $values->start,
                end: $values->end,
            );
        } else {
            $select = $this->parseSelect();
            $source = new SelectSource(
                select: $select,
                start: $select->start,
                end: $select->end,
            );
        }

        $upserts = [];

        while ($this->peek() instanceof OnToken) {
            $upserts[] = $this->parseUpsert();
        }

        $end = $source->end;

        if ($upserts !== []) {
            $end = $upserts[\count($upserts) - 1]->end;
        }

        return new Insert(
            ctes: [],
            table: $table,
            db: null,
            alias: null,
            policy: $policy,
            columns: $columns,
            source: $source,
            upserts: $upserts,
            returning: [],
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `DELETE FROM nm [WHERE expr]` for a trigger body:
     * no alias, no index hint, no RETURNING.
     *
     * @throws ParseError
     */
    private function parseTriggerDelete(): Delete
    {
        $startTok = $this->advance(); // DELETE
        $this->expect(FromToken::class);
        $table = $this->parseName();
        $this->rejectTriggerIndexHint();
        $where = null;

        if ($this->peek() instanceof WhereToken) {
            $this->advance();
            $where = $this->parseExpr();
        }

        $end = $table->end;

        if ($where !== null) {
            $end = $where->end;
        }

        return new Delete(
            ctes: [],
            table: $table,
            db: null,
            alias: null,
            indexHint: null,
            where: $where,
            returning: [],
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `DROP {TABLE|INDEX|VIEW|TRIGGER} [IF EXISTS] nm`.
     *
     * @throws ParseError
     */
    /**
     * Parses an ALTER TABLE statement with one of its nine actions.
     *
     * @throws ParseError
     */
    private function parseAlterTable(AbstractToken $spanStart): AlterTable
    {
        $this->advance(); // ALTER

        $this->expect(TableToken::class);

        $table = $this->parseName();
        $db = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $table;
            $table = $this->parseName();
        }

        $actionTok = $this->peek();

        if ($actionTok === null) {
            throw $this->error('unexpected end of input');
        }

        if ($actionTok instanceof RenameToken) {
            $this->advance(); // RENAME

            if ($this->peek() instanceof ToToken) {
                $this->advance();
                $newName = $this->parseName();

                $action = new RenameTableAction(
                    newName: $newName,
                    start: $actionTok->start,
                    end: $newName->end,
                );
            } else {
                $this->skipOptionalColumn();
                $oldName = $this->parseName();
                $this->expect(ToToken::class);
                $newName = $this->parseName();

                $action = new RenameColumnAction(
                    oldName: $oldName,
                    newName: $newName,
                    start: $actionTok->start,
                    end: $newName->end,
                );
            }
        } elseif ($actionTok instanceof AddToken) {
            $this->advance(); // ADD

            if ($this->peek() instanceof ConstraintToken) {
                $this->advance();
                $name = $this->parseName();
                $this->expect(CheckToken::class);
                [$expr, $last] = $this->parseCheckExpr();
                $onConflict = $this->parseOnConflict();

                $action = new AddCheckAction(
                    name: $name,
                    expr: $expr,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $last)->end,
                );
            } elseif ($this->peek() instanceof CheckToken) {
                $this->advance();
                [$expr, $last] = $this->parseCheckExpr();
                $onConflict = $this->parseOnConflict();

                $action = new AddCheckAction(
                    name: null,
                    expr: $expr,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $last)->end,
                );
            } else {
                $this->skipOptionalColumn();
                $column = $this->parseColumnDef();

                $action = new AddColumnAction(
                    column: $column,
                    start: $actionTok->start,
                    end: $column->end,
                );
            }
        } elseif ($actionTok instanceof DropToken) {
            $this->advance(); // DROP

            if ($this->peek() instanceof ConstraintToken) {
                $this->advance();
                $name = $this->parseName();

                $action = new DropConstraintAction(
                    name: $name,
                    start: $actionTok->start,
                    end: $name->end,
                );
            } else {
                $this->skipOptionalColumn();
                $column = $this->parseName();

                $action = new DropColumnAction(
                    column: $column,
                    start: $actionTok->start,
                    end: $column->end,
                );
            }
        } elseif ($actionTok instanceof AlterToken) {
            $this->advance(); // ALTER
            $this->skipOptionalColumn();
            $column = $this->parseName();

            $setTok = $this->peek();

            if ($setTok === null) {
                throw $this->error('unexpected end of input');
            }

            if ($setTok instanceof SetToken) {
                $this->advance(); // SET
                $this->expect(NotToken::class);
                $this->expect(NullToken::class);
                $onConflict = $this->parseOnConflict();

                $action = new AlterColumnNullAction(
                    column: $column,
                    notNull: true,
                    onConflict: $onConflict,
                    start: $actionTok->start,
                    end: ($onConflict ?? $setTok)->end,
                );
            } elseif ($setTok instanceof DropToken) {
                $this->advance(); // DROP
                $this->expect(NotToken::class);
                $this->expect(NullToken::class);

                $action = new AlterColumnNullAction(
                    column: $column,
                    notNull: false,
                    onConflict: null,
                    start: $actionTok->start,
                    end: $setTok->end,
                );
            } else {
                throw $this->error(
                    'expected SET NOT NULL or DROP NOT NULL',
                    $setTok,
                );
            }
        } else {
            throw $this->error('expected an ALTER TABLE action', $actionTok);
        }

        return new AlterTable(
            table: $table,
            db: $db,
            action: $action,
            start: $spanStart->start,
            end: $action->end,
        );
    }

    /**
     * Consumes the optional COLUMN keyword where the grammar allows it.
     *
     * @throws ParseError
     */
    private function skipOptionalColumn(): void
    {
        if (!$this->peek() instanceof ColumnToken) {
            return;
        }

        $this->advance();
    }

    /**
     * Parses `LP expr RP`, returning the expression and the closing token.
     *
     * @return array{0: AbstractExpr, 1: AbstractToken}
     *
     * @throws ParseError
     */
    private function parseCheckExpr(): array
    {
        $this->expect(LeftParenToken::class);
        $expr = $this->parseExpr();
        $last = $this->expect(RightParenToken::class);

        return [$expr, $last];
    }

    private function parseDrop(AbstractToken $spanStart): Drop
    {
        $this->advance(); // DROP

        $kind = match (true) {
            $this->peek() instanceof TableToken => DropKind::Table,
            $this->peek() instanceof IndexToken => DropKind::Index,
            $this->peek() instanceof ViewToken => DropKind::View,
            $this->peek() instanceof TriggerToken => DropKind::Trigger,
            default => throw $this->error(
                'expected TABLE, INDEX, VIEW, or TRIGGER after DROP',
                $this->peek(),
            ),
        };

        $this->advance(); // kind keyword

        $ifExists = false;

        if ($this->peek() instanceof IfToken) {
            $this->advance();
            $this->expect(ExistsToken::class);
            $ifExists = true;
        }

        $name = $this->parseName();
        $db = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        }

        return new Drop(
            kind: $kind,
            name: $name,
            db: $db,
            ifExists: $ifExists,
            start: $spanStart->start,
            end: $name->end,
        );
    }

    /**
     * Parses `VIRTUAL TABLE [IF NOT EXISTS] fullname USING module [(args)]`.
     * The module argument list is stored as an opaque token stream.
     *
     * @throws ParseError
     */
    private function parseCreateVirtualTable(
        bool $temp,
        AbstractToken $startTok,
    ): CreateVirtualTable {
        $this->advance(); // VIRTUAL

        $this->expect(TableToken::class);

        $ifNotExists = false;

        if ($this->peek() instanceof IfToken) {
            $this->advance();
            $this->expect(NotToken::class);
            $this->expect(ExistsToken::class);
            $ifNotExists = true;
        }

        $name = $this->parseName();
        $db = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        }

        $this->expect(UsingToken::class);

        $module = $this->parseName();
        $end = $module->end;

        $args = [];

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();

            while (true) {
                $token = $this->advance();

                if ($token instanceof RightParenToken) {
                    $end = $token->end;
                    break;
                }

                $args[] = $token;
            }
        }

        return new CreateVirtualTable(
            db: $db,
            name: $name,
            temp: $temp,
            ifNotExists: $ifNotExists,
            module: $module,
            args: $args,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `INDEX [IF NOT EXISTS] nm [DOT nm] ON nm LP sort-list RP
     * [WHERE expr]`.
     *
     * @throws ParseError
     */
    private function parseCreateIndex(
        bool $unique,
        AbstractToken $startTok,
    ): CreateIndex {
        $this->advance(); // INDEX

        $ifNotExists = false;

        if ($this->peek() instanceof IfToken) {
            $this->advance();
            $this->expect(NotToken::class);
            $this->expect(ExistsToken::class);
            $ifNotExists = true;
        }

        $name = $this->parseName();
        $db = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        }

        $this->expect(OnToken::class);

        $table = $this->parseName();

        $this->expect(LeftParenToken::class);
        $columns = $this->parseSortNames();
        $rp = $this->expect(RightParenToken::class);

        $where = null;
        $end = $rp->end;

        if ($this->peek() instanceof WhereToken) {
            $this->advance();
            $where = $this->parseExpr();
            $end = $where->end;
        }

        return new CreateIndex(
            db: $db,
            name: $name,
            unique: $unique,
            ifNotExists: $ifNotExists,
            table: $table,
            columns: $columns,
            where: $where,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses
     * `TABLE [IF NOT EXISTS] fullname (column-list [COMMA cons-list])
     * [table-option {COMMA table-option}]`
     * or `TABLE [IF NOT EXISTS] fullname AS select`.
     *
     * @throws ParseError
     */
    private function parseCreateTable(
        bool $temp,
        AbstractToken $startTok,
    ): CreateTable {
        $this->advance(); // TABLE

        $ifNotExists = false;

        if ($this->peek() instanceof IfToken) {
            $this->advance();
            $this->expect(NotToken::class);
            $this->expect(ExistsToken::class);
            $ifNotExists = true;
        }

        $name = $this->parseName();
        $db = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        }

        if ($this->peek() instanceof AsToken) {
            $this->advance();
            $select = $this->parseSelect();
            $body = new AsSelectBody(
                select: $select,
                start: $select->start,
                end: $select->end,
            );

            return new CreateTable(
                name: $name,
                db: $db,
                temp: $temp,
                ifNotExists: $ifNotExists,
                body: $body,
                start: $startTok->start,
                end: $body->end,
            );
        }

        $lp = $this->expect(LeftParenToken::class);
        [$columns, $constraints, $last] = $this->parseColumnList();
        [$options, $end] = $this->parseTableOptions($last->end);

        $body = new ColumnListBody(
            columns: $columns,
            constraints: $constraints,
            options: $options,
            start: $lp->start,
            end: $end,
        );

        return new CreateTable(
            name: $name,
            db: $db,
            temp: $temp,
            ifNotExists: $ifNotExists,
            body: $body,
            start: $startTok->start,
            end: $body->end,
        );
    }

    /**
     * Parses the parenthesized `column-list [COMMA cons-list]`.
     * Columns come first, always comma-separated; commas between table
     * constraints are optional. A column cannot follow a table constraint.
     *
     * @return array{0: list<ColumnDef>, 1: list<TableConstraintInterface>, 2: ColumnDef|TableConstraintInterface}
     *
     * @throws ParseError
     */
    private function parseColumnList(): array
    {
        $columns = [];
        $constraints = [];
        $seenConstraint = false;

        while (true) {
            $token = $this->peek();

            if ($this->isTableConstraintStart($token)) {
                $constraint = $this->parseTableConstraint();
                $constraints[] = $constraint;
                $last = $constraint;
                $seenConstraint = true;

                if ($this->peek() instanceof CommaToken) {
                    $this->advance();
                    continue;
                }

                if (
                    $this->peek() instanceof RightParenToken
                    || $this->peek() === null
                ) {
                    break;
                }

                continue; // comma between table constraints is optional
            }

            if ($seenConstraint) {
                throw $this->error('expected table constraint', $token);
            }

            $column = $this->parseColumnDef();
            $columns[] = $column;
            $last = $column;

            if ($this->peek() instanceof CommaToken) {
                $this->advance();
                continue;
            }

            break;
        }

        $this->expect(RightParenToken::class);

        return [$columns, $constraints, $last];
    }

    /**
     * Parses `STRICT` / `WITHOUT ROWID` table options after the closing
     * paren; options are comma-separated.
     *
     * @return array{0: list<string>, 1: int}
     *
     * @throws ParseError
     */
    private function parseTableOptions(int $last): array
    {
        $options = [];

        while (true) {
            $token = $this->peek();

            if (
                $token instanceof IdentifierToken
                && \strtoupper($token->text) === 'STRICT'
            ) {
                $this->advance();
                $options[] = 'strict';
                $last = $token->end;
            } elseif ($token instanceof WithoutToken) {
                $this->advance();
                $rowid = $this->peek();

                if (
                    !$rowid instanceof IdentifierToken
                    || \strtoupper($rowid->text) !== 'ROWID'
                ) {
                    throw $this->error('expected ROWID after WITHOUT', $rowid);
                }

                $this->advance();
                $options[] = 'without rowid';
                $last = $rowid->end;
            } else {
                break;
            }

            if ($this->peek() instanceof CommaToken) {
                $this->advance();
                continue;
            }

            break;
        }

        return [$options, $last];
    }

    /**
     * Parses `nm [typetoken] [column-constraint {column-constraint}]`.
     *
     * @throws ParseError
     */
    private function parseColumnDef(): ColumnDef
    {
        $name = $this->parseName();

        $type = new TypeName(
            raw: '',
            precision: null,
            scale: null,
            start: $name->end,
            end: $name->end,
        );

        $token = $this->peek();

        if (
            $token instanceof IdentifierToken
            || $token instanceof StringToken
        ) {
            $type = $this->parseTypeName();
        }

        $constraints = [];

        while (true) {
            $constraint = $this->parseColumnConstraint();

            if ($constraint === null) {
                break;
            }

            $constraints[] = $constraint;
        }

        $end = $type->end;

        if ($constraints !== []) {
            $end = $constraints[\count($constraints) - 1]->end;
        }

        return new ColumnDef(
            name: $name,
            type: $type,
            constraints: $constraints,
            start: $name->start,
            end: $end,
        );
    }

    /**
     * Whether the token starts a table constraint.
     */
    private function isTableConstraintStart(
        #[\SensitiveParameter]
        ?AbstractToken $token,
    ): bool {
        return (
            $token instanceof ConstraintToken
            || $token instanceof PrimaryToken
            || $token instanceof UniqueToken
            || $token instanceof CheckToken
            || $token instanceof ForeignToken
        );
    }

    /**
     * Whether the token starts a column constraint body.
     */
    private function isColumnConstraintStart(
        #[\SensitiveParameter]
        ?AbstractToken $token,
    ): bool {
        return (
            $token instanceof ConstraintToken
            || $token instanceof DefaultToken
            || $token instanceof NullToken
            || $token instanceof NotToken
            || $token instanceof PrimaryToken
            || $token instanceof UniqueToken
            || $token instanceof CheckToken
            || $token instanceof ReferencesToken
            || $token instanceof CollateToken
            || $token instanceof GeneratedToken
            || $token instanceof AsToken
        );
    }

    /**
     * Parses one column constraint, or null when the constraint list is
     * exhausted. An optional `CONSTRAINT nm` wraps the constraint.
     *
     * @throws ParseError
     */
    private function parseColumnConstraint(): ?ColumnConstraintInterface
    {
        $start = $this->peek();

        if ($start === null || !$this->isColumnConstraintStart($start)) {
            return null;
        }

        $name = null;

        if ($start instanceof ConstraintToken) {
            $this->advance();
            $name = $this->parseName();
            $start = $this->peek();

            if ($start === null || !$this->isColumnConstraintStart($start)) {
                throw $this->error('expected column constraint', $start);
            }
        }

        $constraint = $this->parseColumnConstraintBody($start);

        if ($name === null) {
            return $constraint;
        }

        return new ConstraintNamed(
            name: $name,
            constraint: $constraint,
            start: $name->start,
            end: $constraint->end,
        );
    }

    /**
     * Parses the constraint body after an optional `CONSTRAINT nm`.
     *
     * @throws ParseError
     */
    private function parseColumnConstraintBody(AbstractToken $start): ColumnConstraintInterface
    {
        if ($start instanceof DefaultToken) {
            return $this->parseDefaultConstraint();
        }

        if ($start instanceof NullToken) {
            $this->advance();
            $onConflict = $this->parseOnConflict();

            return new NullConstraint(
                start: $start->start,
                end: ($onConflict ?? $start)->end,
            );
        }

        if ($start instanceof NotToken) {
            $next = $this->peekAt(1);

            if (!$next instanceof NullToken && !$next instanceof NotnullToken) {
                throw $this->error('expected NULL after NOT', $next);
            }

            $this->advance();
            $notNull = $this->advance();
            $onConflict = $this->parseOnConflict();

            return new NotNullConstraint(
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $notNull)->end,
            );
        }

        if (
            $start instanceof PrimaryToken
            && $this->peekAt(1) instanceof KeyToken
        ) {
            $this->advance();
            $this->advance();
            $desc = false;
            $last = $start;
            $token = $this->peek();

            if ($token instanceof DescToken) {
                $last = $this->advance();
                $desc = true;
            } elseif ($token instanceof AscToken) {
                $last = $this->advance();
            }

            $onConflict = $this->parseOnConflict();

            if ($onConflict !== null) {
                $last = $onConflict;
            }

            $autoincrement = false;

            if ($this->peek() instanceof AutoincrementToken) {
                $last = $this->advance();
                $autoincrement = true;
            }

            return new PrimaryKeyConstraint(
                desc: $desc,
                onConflict: $onConflict,
                autoincrement: $autoincrement,
                start: $start->start,
                end: $last->end,
            );
        }

        if ($start instanceof UniqueToken) {
            $this->advance();
            $onConflict = $this->parseOnConflict();

            return new UniqueConstraint(
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $start)->end,
            );
        }

        if ($start instanceof CheckToken) {
            return $this->parseCheckConstraint();
        }

        if ($start instanceof ReferencesToken) {
            $this->advance();

            return $this->parseForeignKeyTarget($start);
        }

        if ($start instanceof CollateToken) {
            $this->advance();
            $collation = $this->parseName();

            return new CollateConstraint(
                collation: $collation,
                start: $start->start,
                end: $collation->end,
            );
        }

        if ($start instanceof GeneratedToken || $start instanceof AsToken) {
            return $this->parseGeneratedColumnConstraint($start);
        }

        throw $this->error('expected column constraint', $start);
    }

    /**
     * Parses `DEFAULT` with one of: a parenthesized expression, a signed
     * term, a term, or a bare word (becoming a StringLiteral, true/false
     * becoming IntegerLiteral 1/0).
     *
     * @throws ParseError
     */
    private function parseDefaultConstraint(): DefaultConstraint
    {
        $start = $this->advance(); // DEFAULT

        $value = $this->parseUnary();

        // A bare word (single-part path, unquoted) is a string value —
        // true/false become the integers 1/0.
        $bare = null;

        if ($value instanceof DotPath && \count($value->parts) === 1) {
            $first = $value->parts[0];

            if (!$first->quoted) {
                $bare = $first;
            }
        }

        if ($bare !== null) {
            $word = \strtolower($bare->text);

            if ($word === 'true') {
                $value = new IntegerLiteral(
                    value: '1',
                    start: $bare->start,
                    end: $bare->end,
                );
            } elseif ($word === 'false') {
                $value = new IntegerLiteral(
                    value: '0',
                    start: $bare->start,
                    end: $bare->end,
                );
            } else {
                $value = new StringLiteral(
                    value: $bare->text,
                    start: $bare->start,
                    end: $bare->end,
                );
            }
        }

        return new DefaultConstraint(
            value: $value,
            start: $start->start,
            end: $value->end,
        );
    }

    /**
     * Parses `CHECK LP expr RP`.
     *
     * @throws ParseError
     */
    private function parseCheckConstraint(): CheckConstraint
    {
        $start = $this->advance(); // CHECK
        $this->expect(LeftParenToken::class);
        $expr = $this->parseExpr();
        $last = $this->expect(RightParenToken::class);

        return new CheckConstraint(
            expr: $expr,
            start: $start->start,
            end: $last->end,
        );
    }

    /**
     * Parses `[GENERATED ALWAYS] AS LP expr RP [STORED | VIRTUAL]`.
     *
     * @throws ParseError
     */
    private function parseGeneratedColumnConstraint(AbstractToken $start): GeneratedColumnConstraint
    {
        if ($start instanceof GeneratedToken) {
            $this->advance();
            $this->expect(AlwaysToken::class);
        }

        $this->expect(AsToken::class);
        $this->expect(LeftParenToken::class);
        $expr = $this->parseExpr();
        $last = $this->expect(RightParenToken::class);

        $stored = false;
        $token = $this->peek();

        if ($token instanceof IdentifierToken) {
            $word = \strtoupper($token->text);

            if ($word === 'STORED') {
                $this->advance();
                $last = $token;
                $stored = true;
            } elseif ($word === 'VIRTUAL') {
                $this->advance();
                $last = $token;
            } else {
                throw $this->error('error in generated column', $token);
            }
        }

        return new GeneratedColumnConstraint(
            expr: $expr,
            stored: $stored,
            start: $start->start,
            end: $last->end,
        );
    }

    /**
     * Parses the FK target:
     * `nm [DOT nm] [LP nm-list RP] [ref-args] [defer-subclause]`.
     * Called with the current token at the table name (REFERENCES already
     * consumed).
     *
     * @throws ParseError
     */
    private function parseForeignKeyTarget(AbstractToken $start): ForeignKeyColumnConstraint
    {
        $table = $this->parseName();
        $db = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $table;
            $table = $this->parseName();
        }

        $refColumns = [];

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();
            $refColumns = $this->parseNameList();
            $this->expect(RightParenToken::class);
        }

        [$match, $onDelete, $onUpdate, $last] =
            $this->parseRefArgs($table->end);
        [$deferrable, $initiallyDeferred, $last] =
            $this->parseDeferSubclause($last);

        return new ForeignKeyColumnConstraint(
            table: $table,
            db: $db,
            refColumns: $refColumns,
            match: $match,
            onDelete: $onDelete,
            onUpdate: $onUpdate,
            deferrable: $deferrable,
            initiallyDeferred: $initiallyDeferred,
            start: $start->start,
            end: $last,
        );
    }

    /**
     * Parses comma-separated names.
     *
     * @return list<Name>
     *
     * @throws ParseError
     */
    private function parseNameList(): array
    {
        $names = [$this->parseName()];

        while ($this->peek() instanceof CommaToken) {
            $this->advance();
            $names[] = $this->parseName();
        }

        return $names;
    }

    /**
     * Parses `MATCH nm` / `ON INSERT|DELETE|UPDATE ref-action` arguments.
     * ON INSERT is accepted but has no effect.
     *
     * @return array{0: ?Name, 1: ?ForeignKeyAction, 2: ?ForeignKeyAction, 3: int}
     *
     * @throws ParseError
     */
    private function parseRefArgs(int $last): array
    {
        $match = null;
        $onDelete = null;
        $onUpdate = null;

        while (true) {
            $token = $this->peek();

            if ($token instanceof MatchToken) {
                $this->advance();
                $match = $this->parseName();
                $last = $match->end;
                continue;
            }

            if ($token instanceof OnToken) {
                $this->advance();
                $what = $this->advance();

                if ($what instanceof InsertToken) {
                    $action = $this->parseRefAction();
                    $last = $action->end;
                    continue;
                }

                if ($what instanceof DeleteToken) {
                    $onDelete = $this->parseRefAction();
                    $last = $onDelete->end;
                    continue;
                }

                if ($what instanceof UpdateToken) {
                    $onUpdate = $this->parseRefAction();
                    $last = $onUpdate->end;
                    continue;
                }

                throw $this->error(
                    'expected INSERT, DELETE, or UPDATE after ON',
                    $what,
                );
            }

            break;
        }

        return [$match, $onDelete, $onUpdate, $last];
    }

    /**
     * Parses `SET NULL | SET DEFAULT | CASCADE | RESTRICT | NO ACTION`.
     *
     * @throws ParseError
     */
    private function parseRefAction(): ForeignKeyAction
    {
        $token = $this->peek();

        if ($token instanceof SetToken) {
            $set = $this->advance();
            $what = $this->advance();

            if ($what instanceof NullToken) {
                return new ForeignKeyAction(
                    kind: ForeignKeyActionKind::SetNull,
                    start: $set->start,
                    end: $what->end,
                );
            }

            if ($what instanceof DefaultToken) {
                return new ForeignKeyAction(
                    kind: ForeignKeyActionKind::SetDefault,
                    start: $set->start,
                    end: $what->end,
                );
            }

            throw $this->error('expected NULL or DEFAULT after SET', $what);
        }

        $first = $this->advance();

        if ($first instanceof CascadeToken) {
            return new ForeignKeyAction(
                kind: ForeignKeyActionKind::Cascade,
                start: $first->start,
                end: $first->end,
            );
        }

        if ($first instanceof RestrictToken) {
            return new ForeignKeyAction(
                kind: ForeignKeyActionKind::Restrict,
                start: $first->start,
                end: $first->end,
            );
        }

        if ($first instanceof NoToken && $this->peek() instanceof ActionToken) {
            $action = $this->advance();

            return new ForeignKeyAction(
                kind: ForeignKeyActionKind::NoAction,
                start: $first->start,
                end: $action->end,
            );
        }

        throw $this->error('expected foreign key action', $first);
    }

    /**
     * Parses the optional `DEFERRABLE` / `INITIALLY DEFERRED|IMMEDIATE`
     * subclause following a REFERENCES.
     *
     * @return array{0: bool, 1: bool, 2: int}
     *
     * @throws ParseError
     */
    private function parseDeferSubclause(int $last): array
    {
        $deferrable = false;
        $initiallyDeferred = false;

        if ($this->peek() instanceof DeferrableToken) {
            $last = $this->advance()->end;
            $deferrable = true;
        }

        if ($this->peek() instanceof InitiallyToken) {
            $this->advance();
            $init = $this->advance();

            if ($init instanceof DeferredToken) {
                $initiallyDeferred = true;
            } elseif (!$init instanceof ImmediateToken) {
                throw $this->error(
                    'expected DEFERRED or IMMEDIATE after INITIALLY',
                    $init,
                );
            }

            $last = $init->end;
        }

        return [$deferrable, $initiallyDeferred, $last];
    }

    /**
     * Parses the optional `ON CONFLICT <conflict-type>`.
     *
     * @throws ParseError
     */
    private function parseOnConflict(): ?ConflictPolicy
    {
        if (!$this->peek() instanceof OnToken) {
            return null;
        }

        $on = $this->advance();
        $this->expect(ConflictToken::class);
        $tok = $this->advance();

        $kind = match (true) {
            $tok instanceof RollbackToken => ConflictPolicyKind::Rollback,
            $tok instanceof AbortToken => ConflictPolicyKind::Abort,
            $tok instanceof FailToken => ConflictPolicyKind::Fail,
            $tok instanceof IgnoreToken => ConflictPolicyKind::Ignore,
            $tok instanceof ReplaceToken => ConflictPolicyKind::Replace,
            default => throw $this->error('expected conflict policy', $tok),
        };

        return new ConflictPolicy(
            kind: $kind,
            start: $on->start,
            end: $tok->end,
        );
    }

    /**
     * Parses a table constraint: `[CONSTRAINT nm] …`, including the
     * name-only `CONSTRAINT nm` entry (constraint is null then).
     *
     * @throws ParseError
     */
    private function parseTableConstraint(): TableConstraintInterface
    {
        $start = $this->peek();

        if ($start === null) {
            throw $this->error('unexpected end of input');
        }

        if ($start instanceof ConstraintToken) {
            $this->advance();
            $name = $this->parseName();
            $next = $this->peek();

            if (
                $next === null
                || $next instanceof CommaToken
                || $next instanceof RightParenToken
                || !$this->isTableConstraintBodyStart($next)
            ) {
                return new ConstraintNamedTable(
                    name: $name,
                    constraint: null,
                    start: $name->start,
                    end: $name->end,
                );
            }

            $constraint = $this->parseTableConstraintBody($next);

            return new ConstraintNamedTable(
                name: $name,
                constraint: $constraint,
                start: $name->start,
                end: $constraint->end,
            );
        }

        return $this->parseTableConstraintBody($start);
    }

    /**
     * Whether the token starts a table constraint body.
     */
    private function isTableConstraintBodyStart(
        #[\SensitiveParameter]
        ?AbstractToken $token,
    ): bool {
        return (
            $token instanceof PrimaryToken
            || $token instanceof UniqueToken
            || $token instanceof CheckToken
            || $token instanceof ForeignToken
        );
    }

    /**
     * Parses a table constraint body: PRIMARY KEY / UNIQUE / CHECK /
     * FOREIGN KEY.
     *
     * @throws ParseError
     */
    private function parseTableConstraintBody(AbstractToken $start): TableConstraintInterface
    {
        if (
            $start instanceof PrimaryToken
            && $this->peekAt(1) instanceof KeyToken
        ) {
            $this->advance();
            $this->advance();
            $this->expect(LeftParenToken::class);
            $columns = $this->parseSortNames();
            $autoincrement = false;

            if ($this->peek() instanceof AutoincrementToken) {
                $this->advance();
                $autoincrement = true;
            }

            $last = $this->expect(RightParenToken::class);
            $onConflict = $this->parseOnConflict();

            return new PrimaryKeyTableConstraint(
                columns: $columns,
                autoincrement: $autoincrement,
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $last)->end,
            );
        }

        if ($start instanceof UniqueToken) {
            $this->advance();
            $this->expect(LeftParenToken::class);
            $columns = $this->parseSortNames();
            $last = $this->expect(RightParenToken::class);
            $onConflict = $this->parseOnConflict();

            return new UniqueTableConstraint(
                columns: $columns,
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $last)->end,
            );
        }

        if ($start instanceof CheckToken) {
            $this->advance();
            $this->expect(LeftParenToken::class);
            $expr = $this->parseExpr();
            $last = $this->expect(RightParenToken::class);
            $onConflict = $this->parseOnConflict();

            return new CheckTableConstraint(
                expr: $expr,
                onConflict: $onConflict,
                start: $start->start,
                end: ($onConflict ?? $last)->end,
            );
        }

        if (
            $start instanceof ForeignToken
            && $this->peekAt(1) instanceof KeyToken
        ) {
            $this->advance();
            $this->advance();
            $this->expect(LeftParenToken::class);
            $columns = $this->parseNameList();
            $this->expect(RightParenToken::class);
            $this->expect(ReferencesToken::class);
            $fk = $this->parseForeignKeyTarget($start);

            return new ForeignKeyTableConstraint(
                columns: $columns,
                table: $fk->table,
                db: $fk->db,
                refColumns: $fk->refColumns,
                match: $fk->match,
                onDelete: $fk->onDelete,
                onUpdate: $fk->onUpdate,
                deferrable: $fk->deferrable,
                initiallyDeferred: $fk->initiallyDeferred,
                start: $start->start,
                end: $fk->end,
            );
        }

        throw $this->error('expected table constraint', $start);
    }

    /**
     * Parses comma-separated DDL sort items: `nm [COLLATE ids] [ASC|DESC]`.
     *
     * @return list<SortItem>
     *
     * @throws ParseError
     */
    private function parseSortNames(): array
    {
        $items = [$this->parseSortName()];

        while ($this->peek() instanceof CommaToken) {
            $this->advance();
            $items[] = $this->parseSortName();
        }

        return $items;
    }

    /**
     * Parses one DDL sort item: `nm [COLLATE ids] [ASC | DESC]`.
     *
     * @throws ParseError
     */
    private function parseSortName(): SortItem
    {
        $start = $this->peek();

        if ($start === null) {
            throw $this->error('unexpected end of input');
        }

        $name = $this->parseName();
        $last = $name;

        if ($this->peek() instanceof CollateToken) {
            $this->advance();
            $collation = $this->parseName();
            $name = new CollateExpr(
                expr: $name,
                collation: $collation,
                start: $start->start,
                end: $collation->end,
            );
            $last = $name;
        }

        $order = null;
        $token = $this->peek();

        if ($token instanceof AscToken) {
            $this->advance();
            $last = $token;
            $order = SortOrder::Asc;
        } elseif ($token instanceof DescToken) {
            $this->advance();
            $last = $token;
            $order = SortOrder::Desc;
        }

        return new SortItem(
            expr: $name,
            order: $order,
            nulls: null,
            start: $start->start,
            end: $last->end,
        );
    }

    /**
     * Parses the optional `OR <conflict-type>` after the INSERT/UPDATE keyword.
     */
    private function parseOrConflict(): ?ConflictPolicy
    {
        if (!$this->peek() instanceof OrToken) {
            return null;
        }

        $this->advance();
        $orTok = $this->advance();

        $kind = match (true) {
            $orTok instanceof RollbackToken => ConflictPolicyKind::Rollback,
            $orTok instanceof AbortToken => ConflictPolicyKind::Abort,
            $orTok instanceof FailToken => ConflictPolicyKind::Fail,
            $orTok instanceof IgnoreToken => ConflictPolicyKind::Ignore,
            $orTok instanceof ReplaceToken => ConflictPolicyKind::Replace,
            default => throw $this->error('expected conflict policy', $orTok),
        };

        return new ConflictPolicy(
            kind: $kind,
            start: $orTok->start,
            end: $orTok->end,
        );
    }

    /**
     * Parses `nm [DOT nm] [AS nm]`.
     *
     * @return array{0: Name, 1: ?Name, 2: ?Name} table, db, alias
     */
    private function parseXFullname(): array
    {
        $table = $this->parseName();
        $db = null;

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $table;
            $table = $this->parseName();
        }

        $alias = null;

        if ($this->peek() instanceof AsToken) {
            $this->advance();
            $alias = $this->parseName();
        }

        return [$table, $db, $alias];
    }

    /**
     * Parses `INDEXED BY name` | `NOT INDEXED`.
     */
    private function parseIndexHint(): ?IndexHint
    {
        $token = $this->peek();

        if ($token instanceof IndexedToken) {
            $hintTok = $this->advance();

            if ($this->peek() instanceof ByToken) {
                $this->advance();
                $name = $this->parseName();

                return new IndexHint(
                    notIndexed: false,
                    name: $name,
                    start: $hintTok->start,
                    end: $name->end,
                );
            }
        } elseif (
            $token instanceof NotToken
            && $this->peekAt(1) instanceof IndexedToken
        ) {
            $hintTok = $this->advance();
            $indexedTok = $this->advance();

            return new IndexHint(
                notIndexed: true,
                name: null,
                start: $hintTok->start,
                end: $indexedTok->end,
            );
        }

        return null;
    }

    /**
     * @return list<SelectItem>
     */
    private function parseReturning(): array
    {
        if (!$this->peek() instanceof ReturningToken) {
            return [];
        }

        $this->advance();

        return $this->parseSelectItems();
    }

    /**
     * @return list<SetItem>
     *
     * @throws ParseError
     */
    private function parseSetItems(): array
    {
        $sets = [$this->parseSetItem()];

        while ($this->peek() instanceof CommaToken) {
            $this->advance();
            $sets[] = $this->parseSetItem();
        }

        return $sets;
    }

    /**
     * @throws ParseError
     */
    private function parseSetItem(): SetItem
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        $start = $token->start;

        if ($token instanceof LeftParenToken) {
            $this->advance();
            $columns = [$this->parseName()];

            while ($this->peek() instanceof CommaToken) {
                $this->advance();
                $columns[] = $this->parseName();
            }

            $this->expect(RightParenToken::class);
        } else {
            $columns = [$this->parseName()];
        }

        $this->expect(EqualToken::class);
        $value = $this->parseExpr();

        return new SetItem(
            columns: $columns,
            value: $value,
            start: $start,
            end: $value->end,
        );
    }

    /**
     * Parses `BEGIN [mode] [TRANSACTION [nm]]`.
     *
     * @throws ParseError
     */
    private function parseBegin(AbstractToken $startTok): Begin
    {
        $this->advance();

        $mode = BeginMode::Deferred;
        $end = $startTok->end;
        $token = $this->peek();

        if (
            $token instanceof DeferredToken
            || $token instanceof ImmediateToken
            || $token instanceof ExclusiveToken
        ) {
            $this->advance();
            $end = $token->end;

            $mode = match (true) {
                $token instanceof ImmediateToken => BeginMode::Immediate,
                $token instanceof ExclusiveToken => BeginMode::Exclusive,
                default => BeginMode::Deferred,
            };
        } elseif (
            $token !== null
            && !$token instanceof TransactionToken
            && !$token instanceof SemicolonToken
        ) {
            throw $this->error('expected transaction mode', $token);
        }

        $txTok = $this->peek();

        if ($txTok instanceof TransactionToken) {
            $this->advance();
            $end = $txTok->end;
        }

        $name = null;
        $token = $this->peek();

        if ($token !== null && $this->isName($token)) {
            $name = $this->parseName();
            $end = $name->end;
        }

        return new Begin(
            mode: $mode,
            name: $name,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses `COMMIT [TRANSACTION [nm]]` (END is an alias for COMMIT).
     *
     * @throws ParseError
     */
    private function parseCommit(AbstractToken $startTok): Commit
    {
        $this->advance();

        $end = $startTok->end;

        $txTok = $this->peek();

        if ($txTok instanceof TransactionToken) {
            $this->advance();
            $end = $txTok->end;
        }

        $name = null;
        $token = $this->peek();

        if ($token !== null && $this->isName($token)) {
            $name = $this->parseName();
            $end = $name->end;
        }

        return new Commit(name: $name, start: $startTok->start, end: $end);
    }

    /**
     * Parses `ROLLBACK [TRANSACTION] [nm]` or `ROLLBACK [TRANSACTION]
     * TO [SAVEPOINT] nm`.
     *
     * @throws ParseError
     */
    private function parseRollback(AbstractToken $startTok): StatementInterface
    {
        $this->advance();

        $end = $startTok->end;

        $txTok = $this->peek();

        if ($txTok instanceof TransactionToken) {
            $this->advance();
            $end = $txTok->end;
        }

        if ($this->peek() instanceof ToToken) {
            return $this->parseRollbackTo($startTok);
        }

        $name = null;
        $token = $this->peek();

        if ($token !== null && $this->isName($token)) {
            $name = $this->parseName();
            $end = $name->end;
        }

        return new Rollback(name: $name, start: $startTok->start, end: $end);
    }

    /**
     * Parses `TO [SAVEPOINT] nm` after ROLLBACK [TRANSACTION].
     *
     * @throws ParseError
     */
    private function parseRollbackTo(AbstractToken $startTok): RollbackTo
    {
        $this->advance();

        if ($this->peek() instanceof SavepointToken) {
            $this->advance();
        }

        $name = $this->parseName();

        return new RollbackTo(
            name: $name,
            start: $startTok->start,
            end: $name->end,
        );
    }

    /**
     * Parses `SAVEPOINT nm`.
     *
     * @throws ParseError
     */
    private function parseSavepoint(AbstractToken $startTok): Savepoint
    {
        $this->advance();
        $name = $this->parseName();

        return new Savepoint(
            name: $name,
            start: $startTok->start,
            end: $name->end,
        );
    }

    /**
     * Parses `RELEASE [SAVEPOINT] nm`.
     *
     * @throws ParseError
     */
    private function parseRelease(AbstractToken $startTok): ReleaseSavepoint
    {
        $this->advance();

        if ($this->peek() instanceof SavepointToken) {
            $this->advance();
        }

        $name = $this->parseName();

        return new ReleaseSavepoint(
            name: $name,
            start: $startTok->start,
            end: $name->end,
        );
    }

    /**
     * Parses `ATTACH [DATABASE] expr AS nm [KEY expr]`.
     *
     * @throws ParseError
     */
    private function parseAttach(AbstractToken $startTok): Attach
    {
        $this->advance();

        if ($this->peek() instanceof DatabaseToken) {
            $this->advance();
        }

        $filename = $this->parseExpr();
        $this->expect(AsToken::class);
        $alias = $this->parseName();
        $key = null;

        if ($this->peek() instanceof KeyToken) {
            $this->advance();
            $key = $this->parseExpr();
        }

        return new Attach(
            filename: $filename,
            alias: $alias,
            key: $key,
            start: $startTok->start,
            end: ($key ?? $alias)->end,
        );
    }

    /**
     * Parses `DETACH [DATABASE] expr`.
     *
     * @throws ParseError
     */
    private function parseDetach(AbstractToken $startTok): Detach
    {
        $this->advance();

        if ($this->peek() instanceof DatabaseToken) {
            $this->advance();
        }

        $token = $this->peek();

        if (
            $token instanceof IdentifierToken
            || $token instanceof DoubleQuotedToken
            || $token instanceof BackquotedToken
            || $token instanceof BracketToken
        ) {
            $name = $this->parseName();
        } else {
            $name = $this->parseExpr();
        }

        return new Detach(
            name: $name,
            start: $startTok->start,
            end: $name->end,
        );
    }

    /**
     * Parses `PRAGMA nm [DOT nm] [EQ|LP value RP]`.
     *
     * @throws ParseError
     */
    private function parsePragma(AbstractToken $startTok): Pragma
    {
        $this->advance();
        $name = $this->parseName();

        if ($this->peek() instanceof DotToken) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        } else {
            $db = null;
        }

        $value = null;
        $word = null;
        $end = $name->end;
        $token = $this->peek();

        if ($token instanceof EqualToken) {
            $this->advance();
            [$value, $word, $end] = $this->parsePragmaValue();
        } elseif ($token instanceof LeftParenToken) {
            $this->advance();
            [$value, $word] = $this->parsePragmaValue();
            $end = $this->expect(RightParenToken::class)->end;
        } elseif ($token !== null && !$token instanceof SemicolonToken) {
            throw $this->error('expected = or (', $token);
        }

        return new Pragma(
            name: $name,
            db: $db,
            value: $value,
            word: $word,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * Parses a pragma value: a (signed) number becomes an expression, a
     * word (ON / DELETE / DEFAULT or a plain id) is kept as text.
     *
     * @return array{0: ?AbstractExpr, 1: ?string, 2: int} value, word, end
     *
     * @throws ParseError
     */
    private function parsePragmaValue(): array
    {
        $token = $this->peek();

        if (
            $token instanceof PlusToken
            || $token instanceof MinusToken
            || $token instanceof IntegerToken
            || $token instanceof RealToken
            || $token instanceof NumberWithSeparatorsToken
        ) {
            $expr = $this->parseUnary();

            return [$expr, null, $expr->end];
        }

        if (
            $token !== null
            && (
                $this->isName($token)
                || $token instanceof OnToken
                || $token instanceof DefaultToken
                || $token instanceof DeleteToken
            )
        ) {
            $this->advance();

            return [null, $token->text, $token->end];
        }

        throw $this->error('expected pragma value', $token);
    }

    /**
     * Parses `VACUUM [nm] [INTO expr]`.
     *
     * @throws ParseError
     */
    private function parseVacuum(AbstractToken $startTok): Vacuum
    {
        $this->advance();

        $db = null;
        $token = $this->peek();

        if ($token !== null && $this->isName($token)) {
            $db = $this->parseName();
        }

        $into = null;

        if ($this->peek() instanceof IntoToken) {
            $this->advance();
            $into = $this->parseExpr();
        }

        return new Vacuum(
            db: $db,
            into: $into,
            start: $startTok->start,
            end: ($into ?? $db ?? $startTok)->end,
        );
    }

    /**
     * Parses `REINDEX [nm [DOT nm]]`.
     *
     * @throws ParseError
     */
    private function parseReindex(AbstractToken $startTok): Reindex
    {
        $this->advance();

        $name = null;
        $db = null;
        $token = $this->peek();

        if ($token !== null && $this->isName($token)) {
            $name = $this->parseName();

            if ($this->peek() instanceof DotToken) {
                $this->advance();
                $db = $name;
                $name = $this->parseName();
            }
        }

        return new Reindex(
            name: $name,
            db: $db,
            start: $startTok->start,
            end: ($name ?? $startTok)->end,
        );
    }

    /**
     * Parses `ANALYZE [nm [DOT nm]]`.
     *
     * @throws ParseError
     */
    private function parseAnalyze(AbstractToken $startTok): Analyze
    {
        $this->advance();

        $name = null;
        $db = null;
        $token = $this->peek();

        if ($token !== null && $this->isName($token)) {
            $name = $this->parseName();

            if ($this->peek() instanceof DotToken) {
                $this->advance();
                $db = $name;
                $name = $this->parseName();
            }
        }

        return new Analyze(
            name: $name,
            db: $db,
            start: $startTok->start,
            end: ($name ?? $startTok)->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseExplain(): Explain
    {
        $kw = $this->advance();
        $queryPlan = false;

        if (
            $this->peek() instanceof QueryToken
            && $this->peekAt(1) instanceof PlanToken
        ) {
            $this->advance();
            $this->advance();
            $queryPlan = true;
        }

        $statement = $this->parseCmd();

        return new Explain(
            queryPlan: $queryPlan,
            statement: $statement,
            start: $kw->start,
            end: $statement->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseSelect(): Select
    {
        $startTok = $this->peek();

        if ($startTok === null) {
            throw $this->error('unexpected end of input');
        }

        $ctes = [];
        $recursive = false;

        if ($startTok instanceof WithToken) {
            $this->advance();
            [$ctes, $recursive] = $this->parseCtes();
        }

        return $this->parseSelectCore($ctes, $recursive, $startTok);
    }

    /**
     * @param list<Cte> $ctes
     */
    private function parseSelectCore(
        array $ctes,
        bool $recursive,
        AbstractToken $startTok,
    ): Select {
        $body = $this->parseSelectOp();

        /** @var AbstractAstNode&SelectOpInterface $body */

        return new Select(
            ctes: $ctes,
            recursive: $recursive,
            body: $body,
            start: $startTok->start,
            end: $body->end,
        );
    }

    /**
     * Parses the CTE list after WITH.
     *
     * @return array{0: list<Cte>, 1: bool}
     *
     * @throws ParseError
     */
    private function parseCtes(): array
    {
        $recursive = false;

        if ($this->peek() instanceof RecursiveToken) {
            $this->advance();
            $recursive = true;
        }

        $ctes = [$this->parseCte()];

        while ($this->peek() instanceof CommaToken) {
            $this->advance();
            $ctes[] = $this->parseCte();
        }

        return [$ctes, $recursive];
    }

    /**
     * @throws ParseError
     */
    private function parseCte(): Cte
    {
        $name = $this->parseName();
        $columns = [];

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();
            $columns = [$this->parseName()];

            while ($this->peek() instanceof CommaToken) {
                $this->advance();
                $columns[] = $this->parseName();
            }

            $this->expect(RightParenToken::class);
        }

        $this->expect(AsToken::class);

        $materialized = CteMaterialized::Any;
        $token = $this->peek();

        if (
            $token instanceof NotToken
            && $this->peekAt(1) instanceof MaterializedToken
        ) {
            $this->advance();
            $this->advance();
            $materialized = CteMaterialized::No;
        } elseif ($token instanceof MaterializedToken) {
            $this->advance();
            $materialized = CteMaterialized::Yes;
        }

        $this->expect(LeftParenToken::class);
        $select = $this->parseSelect();
        $rp = $this->expect(RightParenToken::class);

        return new Cte(
            name: $name,
            columns: $columns,
            materialized: $materialized,
            select: $select,
            start: $name->start,
            end: $rp->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseSelectOp(): SelectOpInterface
    {
        $token = $this->peek();

        if ($token instanceof SelectToken) {
            $first = $this->parseSingleSelect();
        } elseif ($token instanceof ValuesToken) {
            $first = $this->parseValues();
        } else {
            throw $this->error('expected SELECT or VALUES');
        }

        $terms = [];
        $token = $this->peek();

        while (
            $token instanceof UnionToken
            || $token instanceof ExceptToken
            || $token instanceof IntersectToken
        ) {
            $opTok = $this->advance();

            if (
                $opTok instanceof UnionToken
                && $this->peek() instanceof AllToken
            ) {
                $this->advance();
                $op = CompoundOp::UnionAll;
            } else {
                $op = match (true) {
                    $opTok instanceof UnionToken => CompoundOp::Union,
                    $opTok instanceof ExceptToken => CompoundOp::Except,
                    $opTok instanceof IntersectToken => CompoundOp::Intersect,
                    default => throw $this->error(
                        'unknown compound operator',
                        $opTok,
                    ),
                };
            }

            $token = $this->peek();

            if ($token instanceof SelectToken) {
                $select = $this->parseSingleSelect();
            } elseif ($token instanceof ValuesToken) {
                $select = $this->parseValues();
            } else {
                throw $this->error('expected SELECT or VALUES');
            }

            $terms[] = new CompoundTerm(
                op: $op,
                select: $select,
                start: $opTok->start,
                end: $select->end,
            );

            $token = $this->peek();
        }

        if ($terms === []) {
            return $first;
        }

        $last = $terms[\count($terms) - 1];

        return new CompoundSelect(
            first: $first,
            terms: $terms,
            start: $first->start,
            end: $last->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseSingleSelect(): SingleSelect
    {
        $keyword = $this->expect(SelectToken::class);

        $distinct = Distinct::None;
        $token = $this->peek();

        if ($token instanceof DistinctToken) {
            $this->advance();
            $distinct = Distinct::Distinct;
        } elseif ($token instanceof AllToken) {
            $this->advance();
            $distinct = Distinct::All;
        }

        $items = $this->parseSelectItems();
        $from = $this->parseFrom();
        $where = null;

        if ($this->peek() instanceof WhereToken) {
            $this->advance();
            $where = $this->parseExpr();
        }

        $groupBy = [];
        $having = null;

        if ($this->peek() instanceof GroupToken) {
            $this->advance();
            $this->expect(ByToken::class);
            $groupBy[] = $this->parseExpr();

            while ($this->peek() instanceof CommaToken) {
                $this->advance();
                $groupBy[] = $this->parseExpr();
            }

            if ($this->peek() instanceof HavingToken) {
                $this->advance();
                $having = $this->parseExpr();
            }
        }

        $window = [];

        if ($this->peek() instanceof WindowToken) {
            $this->advance();
            $wName = $this->parseName();
            $this->expect(AsToken::class);
            $wSpec = $this->parseWindowSpec();

            $window[] = new WindowDefn(
                name: $wName,
                spec: $wSpec,
                start: $wName->start,
                end: $wSpec->end,
            );

            while ($this->peek() instanceof CommaToken) {
                $this->advance();
                $wName = $this->parseName();
                $this->expect(AsToken::class);
                $wSpec = $this->parseWindowSpec();

                $window[] = new WindowDefn(
                    name: $wName,
                    spec: $wSpec,
                    start: $wName->start,
                    end: $wSpec->end,
                );
            }
        }

        $orderBy = [];

        if ($this->peek() instanceof OrderToken) {
            $this->advance();
            $this->expect(ByToken::class);
            $orderBy = $this->parseSortItems();
        }

        $limit = null;

        if ($this->peek() instanceof LimitToken) {
            $limit = $this->parseLimit();
        }

        $end = $items[\count($items) - 1]->end;

        if ($from !== []) {
            $end = $from[\count($from) - 1]->end;
        }

        if ($where !== null) {
            $end = $where->end;
        }

        if ($groupBy !== []) {
            $end = $groupBy[\count($groupBy) - 1]->end;
        }

        if ($orderBy !== []) {
            $end = $orderBy[\count($orderBy) - 1]->end;
        }

        if ($having !== null) {
            $end = $having->end;
        }

        if ($window !== []) {
            $end = $window[\count($window) - 1]->end;
        }

        if ($limit !== null) {
            $end = $limit->end;
        }

        return new SingleSelect(
            distinct: $distinct,
            items: $items,
            from: $from,
            where: $where,
            groupBy: $groupBy,
            having: $having,
            window: $window,
            orderBy: $orderBy,
            limit: $limit,
            start: $keyword->start,
            end: $end,
        );
    }

    /**
     * Parses a keyword token that is used as a plain identifier.
     */
    private function parseKeywordName(
        #[\SensitiveParameter]
        AbstractToken $token,
    ): Name {
        $this->advance();

        return new Name(
            text: $token->text,
            quoted: false,
            start: $token->start,
            end: $token->end,
        );
    }

    /**
     * @return array{0: list<AbstractExpr>, 1: AbstractToken}
     *
     * @throws ParseError
     */
    private function parseValueRow(): array
    {
        $this->expect(LeftParenToken::class);
        $row = [];

        if (!$this->peek() instanceof RightParenToken) {
            $row[] = $this->parseExpr();

            while ($this->peek() instanceof CommaToken) {
                $this->advance();
                $row[] = $this->parseExpr();
            }
        }

        $rp = $this->expect(RightParenToken::class);

        return [$row, $rp];
    }

    /**
     * @throws ParseError
     */
    private function parseValues(): Values
    {
        $keyword = $this->expect(ValuesToken::class);
        $rows = [];
        [$row, $rp] = $this->parseValueRow();
        $rows[] = $row;
        $end = $rp->end;

        while ($this->peek() instanceof CommaToken) {
            $this->advance();
            [$row, $rp] = $this->parseValueRow();
            $rows[] = $row;
            $end = $rp->end;
        }

        return new Values(rows: $rows, start: $keyword->start, end: $end);
    }

    /**
     * @return list<SelectItem>
     */
    private function parseSelectItems(): array
    {
        $items = [$this->parseSelectItem()];

        while ($this->peek() instanceof CommaToken) {
            $this->advance();
            $items[] = $this->parseSelectItem();
        }

        return $items;
    }

    /**
     * @throws ParseError
     */
    private function parseSelectItem(): SelectItem
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        $start = $token->start;

        if ($token instanceof StarToken) {
            $this->advance();

            return new SelectItem(
                expr: new Star(start: $start, end: $token->end),
                starTable: null,
                alias: null,
                start: $start,
                end: $token->end,
            );
        }

        if (
            $this->isName($token)
            && $this->peekAt(1) instanceof DotToken
            && $this->peekAt(2) instanceof StarToken
        ) {
            $name = $this->parseName();
            $this->advance();
            $star = $this->advance();

            return new SelectItem(
                expr: null,
                starTable: $name,
                alias: null,
                start: $start,
                end: $star->end,
            );
        }

        $expr = $this->parseExpr();

        return $this->finishSelectItem($expr, $start);
    }

    private function parseExpr(): AbstractExpr
    {
        return $this->parseOr();
    }

    private function parseOr(): AbstractExpr
    {
        $left = $this->parseAnd();

        while ($this->peek() instanceof OrToken) {
            $this->advance();
            $left = $this->binary($left, BinaryOperator::Or, $this->parseAnd());
        }

        return $left;
    }

    private function parseAnd(): AbstractExpr
    {
        $left = $this->parseNot();

        while ($this->peek() instanceof AndToken) {
            $this->advance();
            $left = $this->binary(
                $left,
                BinaryOperator::And,
                $this->parseNot(),
            );
        }

        return $left;
    }

    private function parseNot(): AbstractExpr
    {
        if ($this->peek() instanceof NotToken) {
            $not = $this->advance();
            $operand = $this->parseNot();

            return new UnaryExpr(
                op: UnaryOperator::Not,
                operand: $operand,
                start: $not->start,
                end: $operand->end,
            );
        }

        return $this->parseCmp();
    }

    /**
     * @throws ParseError
     */
    private function parseCmp(): AbstractExpr
    {
        $left = $this->parseCollate();

        while (true) {
            $token = $this->peek();
            $next = $this->peekAt(1);
            $not = false;

            if (
                $token instanceof NotToken
                && (
                    $next instanceof LikeKeywordToken
                    || $next instanceof MatchToken
                    || $next instanceof InToken
                    || $next instanceof BetweenToken
                )
            ) {
                $this->advance();
                $not = true;
                $token = $next;
            }

            if ($token instanceof EqualToken) {
                $this->advance();
                $left = $this->binary(
                    $left,
                    BinaryOperator::Equal,
                    $this->parseCollate(),
                );
                continue;
            }

            if ($token instanceof NotEqualToken) {
                $this->advance();
                $left = $this->binary(
                    $left,
                    BinaryOperator::NotEqual,
                    $this->parseCollate(),
                );
                continue;
            }

            if ($token instanceof LessThanToken) {
                $this->advance();
                $left = $this->binary(
                    $left,
                    BinaryOperator::Less,
                    $this->parseCollate(),
                );
                continue;
            }

            if ($token instanceof LessEqualToken) {
                $this->advance();
                $left = $this->binary(
                    $left,
                    BinaryOperator::LessEqual,
                    $this->parseCollate(),
                );
                continue;
            }

            if ($token instanceof GreaterThanToken) {
                $this->advance();
                $left = $this->binary(
                    $left,
                    BinaryOperator::Greater,
                    $this->parseCollate(),
                );
                continue;
            }

            if ($token instanceof GreaterEqualToken) {
                $this->advance();
                $left = $this->binary(
                    $left,
                    BinaryOperator::GreaterEqual,
                    $this->parseCollate(),
                );
                continue;
            }

            if ($token instanceof IsToken) {
                $left = $this->parseIs($left);
                continue;
            }

            if ($token instanceof IsnullToken) {
                $this->advance();
                $left = new IsExpr(
                    left: $left,
                    right: null,
                    mode: IsMode::IsNull,
                    start: $left->start,
                    end: $token->end,
                );
                continue;
            }

            if ($token instanceof NotnullToken) {
                $this->advance();
                $left = new IsExpr(
                    left: $left,
                    right: null,
                    mode: IsMode::NotNull,
                    start: $left->start,
                    end: $token->end,
                );
                continue;
            }

            if ($token instanceof NotToken && $next instanceof NullToken) {
                $this->advance();
                $null = $this->advance();
                $left = new IsExpr(
                    left: $left,
                    right: null,
                    mode: IsMode::NotNull,
                    start: $left->start,
                    end: $null->end,
                );
                continue;
            }

            if ($token instanceof LikeKeywordToken) {
                $this->advance();
                $right = $this->parseCollate();
                $escape = null;

                if ($this->peek() instanceof EscapeToken) {
                    $this->advance();
                    $escape = $this->parseCollate();
                }

                $op = match (\strtolower($token->text)) {
                    'like' => LikeOp::Like,
                    'glob' => LikeOp::Glob,
                    'regexp' => LikeOp::Regexp,
                    default => throw $this->error(
                        'unknown like operator',
                        $token,
                    ),
                };

                $left = new LikeExpr(
                    left: $left,
                    right: $right,
                    op: $op,
                    not: $not,
                    escape: $escape,
                    start: $left->start,
                    end: ($escape ?? $right)->end,
                );
                continue;
            }

            if ($token instanceof MatchToken) {
                $this->advance();
                $right = $this->parseCollate();
                $left = new LikeExpr(
                    left: $left,
                    right: $right,
                    op: LikeOp::Match,
                    not: $not,
                    escape: null,
                    start: $left->start,
                    end: $right->end,
                );
                continue;
            }

            if ($token instanceof InToken) {
                $this->advance();
                $rhs = $this->parseInRhs();
                $left = new InExpr(
                    expr: $left,
                    rhs: $rhs,
                    not: $not,
                    start: $left->start,
                    end: $rhs instanceof AbstractAstNode
                        ? $rhs->end
                        : $left->end,
                );
                continue;
            }

            if ($token instanceof BetweenToken) {
                $this->advance();
                $low = $this->parseCollate();
                $this->expect(AndToken::class);
                $high = $this->parseCollate();
                $left = new BetweenExpr(
                    expr: $left,
                    low: $low,
                    high: $high,
                    not: $not,
                    start: $left->start,
                    end: $high->end,
                );
                continue;
            }

            break;
        }

        return $left;
    }

    /**
     * @throws ParseError
     */
    private function parseIs(AbstractExpr $left): IsExpr
    {
        $this->advance(); // IS
        $not = $this->peek() instanceof NotToken;

        if ($not) {
            $this->advance();
        }

        if ($this->peek() instanceof DistinctToken) {
            $this->advance();
            $this->expect(FromToken::class);
            $right = $this->parseCollate();

            return new IsExpr(
                left: $left,
                right: $right,
                mode: $not ? IsMode::Is : IsMode::IsNot,
                start: $left->start,
                end: $right->end,
            );
        }

        if ($this->peek() instanceof NullToken) {
            $null = $this->advance();

            return new IsExpr(
                left: $left,
                right: null,
                mode: $not ? IsMode::IsNot : IsMode::IsNull,
                start: $left->start,
                end: $null->end,
            );
        }

        $right = $this->parseCollate();

        return new IsExpr(
            left: $left,
            right: $right,
            mode: $not ? IsMode::IsNot : IsMode::Is,
            start: $left->start,
            end: $right->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseCollate(): AbstractExpr
    {
        $left = $this->parseArrowRight();

        while ($this->peek() instanceof CollateToken) {
            $this->advance();
            $name = $this->parseName();
            $left = new CollateExpr(
                expr: $left,
                collation: $name,
                start: $left->start,
                end: $name->end,
            );
        }

        return $left;
    }

    /**
     * ->> binds looser than ||.
     */
    private function parseArrowRight(): AbstractExpr
    {
        $left = $this->parseConcat();

        while (true) {
            $ptr = $this->peek();

            if (!$ptr instanceof PointerToken || $ptr->text !== '->>') {
                break;
            }

            $this->advance();
            $left = $this->binary(
                $left,
                BinaryOperator::ArrowArrow,
                $this->parseConcat(),
            );
        }

        return $left;
    }

    private function parseConcat(): AbstractExpr
    {
        $left = $this->parseArrow();

        while ($this->peek() instanceof ConcatToken) {
            $this->advance();
            $left = $this->binary(
                $left,
                BinaryOperator::Concat,
                $this->parseArrow(),
            );
        }

        return $left;
    }

    /**
     * -> binds tighter than ||.
     */
    private function parseArrow(): AbstractExpr
    {
        $left = $this->parseBitOr();

        while (true) {
            $ptr = $this->peek();

            if (!$ptr instanceof PointerToken || $ptr->text !== '->') {
                break;
            }

            $this->advance();
            $left = $this->binary(
                $left,
                BinaryOperator::Arrow,
                $this->parseBitOr(),
            );
        }

        return $left;
    }

    private function parseBitOr(): AbstractExpr
    {
        $left = $this->parseBitAnd();

        while ($this->peek() instanceof BitOrToken) {
            $this->advance();
            $left = $this->binary(
                $left,
                BinaryOperator::BitOr,
                $this->parseBitAnd(),
            );
        }

        return $left;
    }

    private function parseBitAnd(): AbstractExpr
    {
        $left = $this->parseShift();

        while ($this->peek() instanceof BitAndToken) {
            $this->advance();
            $left = $this->binary(
                $left,
                BinaryOperator::BitAnd,
                $this->parseShift(),
            );
        }

        return $left;
    }

    private function parseShift(): AbstractExpr
    {
        $left = $this->parseAdditive();

        while (true) {
            if ($this->peek() instanceof LeftShiftToken) {
                $op = BinaryOperator::ShiftLeft;
            } elseif ($this->peek() instanceof RightShiftToken) {
                $op = BinaryOperator::ShiftRight;
            } else {
                break;
            }

            $this->advance();
            $left = $this->binary($left, $op, $this->parseAdditive());
        }

        return $left;
    }

    private function parseAdditive(): AbstractExpr
    {
        $left = $this->parseMultiplicative();

        while (true) {
            if ($this->peek() instanceof PlusToken) {
                $op = BinaryOperator::Plus;
            } elseif ($this->peek() instanceof MinusToken) {
                $op = BinaryOperator::Minus;
            } else {
                break;
            }

            $this->advance();
            $left = $this->binary($left, $op, $this->parseMultiplicative());
        }

        return $left;
    }

    private function parseMultiplicative(): AbstractExpr
    {
        $left = $this->parseUnary();

        while (true) {
            if ($this->peek() instanceof StarToken) {
                $op = BinaryOperator::Multiply;
            } elseif ($this->peek() instanceof SlashToken) {
                $op = BinaryOperator::Divide;
            } elseif ($this->peek() instanceof PercentToken) {
                $op = BinaryOperator::Modulo;
            } else {
                break;
            }

            $this->advance();
            $left = $this->binary($left, $op, $this->parseUnary());
        }

        return $left;
    }

    /**
     * @throws ParseError
     */
    private function parseUnary(): AbstractExpr
    {
        $token = $this->peek();

        if ($token instanceof PlusToken) {
            $this->advance();
            $operand = $this->parseUnary();

            return new UnaryExpr(
                op: UnaryOperator::Plus,
                operand: $operand,
                start: $token->start,
                end: $operand->end,
            );
        }

        if ($token instanceof MinusToken) {
            $this->advance();
            $operand = $this->parseUnary();

            return new UnaryExpr(
                op: UnaryOperator::Minus,
                operand: $operand,
                start: $token->start,
                end: $operand->end,
            );
        }

        if ($token instanceof BitNotToken) {
            $this->advance();
            $operand = $this->parseUnary();

            return new UnaryExpr(
                op: UnaryOperator::BitNot,
                operand: $operand,
                start: $token->start,
                end: $operand->end,
            );
        }

        return $this->parseAtom();
    }

    /**
     * @throws ParseError
     */
    private function parseAtom(): AbstractExpr
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if ($token instanceof LeftParenToken) {
            if ($this->peekAt(1) instanceof SelectToken) {
                return $this->parseSubquery();
            }

            return $this->parseParen();
        }

        if ($token instanceof IntegerToken) {
            return $this->parseInteger($token);
        }

        if ($token instanceof RealToken) {
            $this->advance();

            return new FloatLiteral(
                value: $token->text,
                start: $token->start,
                end: $token->end,
            );
        }

        if ($token instanceof NumberWithSeparatorsToken) {
            return $this->parseNumberWithSeparators();
        }

        if ($token instanceof BlobToken) {
            $this->advance();

            return new BlobLiteral(
                hex: \substr($token->text, 2, -1),
                start: $token->start,
                end: $token->end,
            );
        }

        if ($token instanceof NullToken) {
            $this->advance();

            return new NullLiteral(start: $token->start, end: $token->end);
        }

        if ($token instanceof StringToken) {
            return $this->parseStringLiteral();
        }

        if (
            $token instanceof CaseToken
            && (
                $this->peekAt(1) instanceof WhenToken
                || $this->isName($this->peekAt(1))
                && $this->peekAt(2) instanceof WhenToken
            )
        ) {
            return $this->parseCase();
        }

        if ($token instanceof CastToken) {
            return $this->parseCast();
        }

        if ($token instanceof ExistsToken) {
            $kw = $this->advance();
            $this->expect(LeftParenToken::class);
            $select = $this->parseSelect();
            $rp = $this->expect(RightParenToken::class);

            return new Exists(
                select: $select,
                start: $kw->start,
                end: $rp->end,
            );
        }

        if ($token instanceof CurrentTimeKeywordToken) {
            $this->advance();

            $kind = match (\strtolower($token->text)) {
                'current_date' => CurrentTimeKind::Date,
                'current_time' => CurrentTimeKind::Time,
                'current_timestamp' => CurrentTimeKind::Timestamp,
                default => throw $this->error(
                    'unknown CURRENT keyword',
                    $token,
                ),
            };

            return new CurrentTime(
                kind: $kind,
                start: $token->start,
                end: $token->end,
            );
        }

        if ($token instanceof VariableToken) {
            $this->advance();
            $prefix = $token->text[0];
            $name = \substr($token->text, 1);
            $key = $prefix . $name;

            // bare ? parameters are positional: each occurrence is new
            if ($key !== '?' && isset($this->parameterMap[$key])) {
                return $this->parameterMap[$key];
            }

            $parameter = new Parameter(
                prefix: $prefix,
                name: $name,
                index: \count($this->seenParameters) + 1,
                start: $token->start,
                end: $token->end,
            );

            if ($key !== '?') {
                $this->parameterMap[$key] = $parameter;
            }

            $this->seenParameters[] = $parameter;

            return $parameter;
        }

        if ($this->isExprName($token)) {
            if ($token instanceof IdentifierToken) {
                $lower = \strtolower($token->text);

                if ($lower === 'true' || $lower === 'false') {
                    $this->advance();

                    return new IntegerLiteral(
                        value: $lower === 'true' ? '1' : '0',
                        start: $token->start,
                        end: $token->end,
                    );
                }
            }

            $name = $this->parseName();

            if ($this->peek() instanceof LeftParenToken) {
                return $this->parseCall($name);
            }

            return $this->parseDotPath($name);
        }

        throw $this->error('expected expression', $token);
    }

    /**
     * Parenthesized expression: grouping for a single expression, a Vector
     * when comma-separated.
     *
     * @throws ParseError
     */
    private function parseParen(): AbstractExpr
    {
        $lp = $this->advance();
        $first = $this->parseExpr();

        if ($this->peek() instanceof CommaToken) {
            $items = [$first];

            while ($this->peek() instanceof CommaToken) {
                $this->advance();
                $items[] = $this->parseExpr();
            }

            $rp = $this->expect(RightParenToken::class);

            return new Vector(items: $items, start: $lp->start, end: $rp->end);
        }

        $this->expect(RightParenToken::class);

        return $first;
    }

    /**
     * @throws ParseError
     */
    private function parseInRhs(): InRhsInterface
    {
        $token = $this->peek();

        if ($token instanceof LeftParenToken) {
            $this->advance();

            if ($this->peek() instanceof SelectToken) {
                $select = $this->parseSelect();
                $rp = $this->expect(RightParenToken::class);

                return new InSelect(
                    select: $select,
                    start: $token->start,
                    end: $rp->end,
                );
            }

            $items = [];

            if ($this->peek() instanceof RightParenToken) {
                // empty list: IN ()
            } else {
                $items[] = $this->parseExpr();

                while ($this->peek() instanceof CommaToken) {
                    $this->advance();
                    $items[] = $this->parseExpr();
                }
            }

            $rp = $this->expect(RightParenToken::class);

            return new InList(
                items: $items,
                start: $token->start,
                end: $rp->end,
            );
        }

        // Table or table-valued function
        $name = $this->parseName();
        $db = null;

        if (
            $this->peek() instanceof DotToken
            && $this->isName($this->peekAt(1))
        ) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        }

        $funcArgs = [];

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();

            if ($this->peek() instanceof RightParenToken) {
                // f()
            } else {
                $funcArgs[] = $this->parseExpr();

                while ($this->peek() instanceof CommaToken) {
                    $this->advance();
                    $funcArgs[] = $this->parseExpr();
                }
            }

            $this->expect(RightParenToken::class);
        }

        return new InTable(
            name: $name,
            db: $db,
            funcArgs: $funcArgs,
            start: ($db ?? $name)->start,
            end: $name->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseStringLiteral(): StringLiteral
    {
        $token = $this->advance();
        $value = \str_replace("''", "'", \substr($token->text, 1, -1));

        return new StringLiteral(
            value: $value,
            start: $token->start,
            end: $token->end,
        );
    }

    private function binary(
        AbstractExpr $left,
        BinaryOperator $op,
        AbstractExpr $right,
    ): BinaryExpr {
        return new BinaryExpr(
            op: $op,
            left: $left,
            right: $right,
            start: $left->start,
            end: $right->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseDotPath(Name $first): DotPath
    {
        $parts = [$first];

        while (
            $this->peek() instanceof DotToken
            && $this->isName($this->peekAt(1))
        ) {
            if (\count($parts) >= 3) {
                throw $this->error('too many dots in path');
            }

            $this->advance();
            $parts[] = $this->parseName();
        }

        $last = $parts[\count($parts) - 1];

        return new DotPath(
            parts: $parts,
            start: $first->start,
            end: $last->end,
        );
    }

    /**
     * Function call: name ( [DISTINCT|ALL] ( expr, ... | * ) [ORDER BY …] ).
     *
     * @throws ParseError
     */
    private function parseCall(Name $name): Call
    {
        $this->expect(LeftParenToken::class);
        $star = false;
        $distinct = null;
        $args = [];

        $token = $this->peek();

        if (!$token instanceof RightParenToken) {
            if ($token instanceof DistinctToken) {
                $this->advance();
                $distinct = Distinct::Distinct;
            } elseif ($token instanceof AllToken) {
                $this->advance();
                $distinct = Distinct::All;
            } else {
                $token = $this->peek();
            }

            if ($token instanceof StarToken) {
                $this->advance();
                $star = true;
            } else {
                $args[] = $this->parseExpr();

                while ($this->peek() instanceof CommaToken) {
                    $this->advance();
                    $args[] = $this->parseExpr();
                }
            }
        }

        $orderBy = [];

        if ($this->peek() instanceof OrderToken) {
            $this->advance();
            $this->expect(ByToken::class);
            $orderBy = $this->parseSortItems();
        }

        $rp = $this->expect(RightParenToken::class);

        $filter = null;
        $window = null;

        if ($this->peek() instanceof FilterToken) {
            $this->advance();
            $this->expect(LeftParenToken::class);
            $this->expect(WhereToken::class);
            $filter = $this->parseExpr();
            $this->expect(RightParenToken::class);
        }

        if ($this->peek() instanceof OverToken) {
            $window = $this->parseWindowRef();
        }

        $end = $rp->end;

        if ($filter !== null) {
            $end = $filter->end;
        }

        if ($window !== null) {
            $end = $window->end;
        }

        return new Call(
            name: $name,
            args: $args,
            star: $star,
            distinct: $distinct,
            orderBy: $orderBy,
            filter: $filter,
            window: $window,
            start: $name->start,
            end: $end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseWindowRef(): WindowRef
    {
        $over = $this->advance();
        $spec = null;
        $name = null;

        if ($this->peek() instanceof LeftParenToken) {
            $spec = $this->parseWindowSpec();
        } else {
            $name = $this->parseName();
        }

        return new WindowRef(
            spec: $spec,
            name: $name,
            start: $over->start,
            end: $spec->end ?? $name->end ?? $over->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseWindowSpec(): WindowSpec
    {
        $lp = $this->expect(LeftParenToken::class);
        $base = null;
        $partitionBy = [];
        $orderBy = [];
        $frame = null;

        $first = $this->peek();
        $second = $this->peekAt(1);

        if (
            $first instanceof IdentifierToken
            && (
                $second instanceof PartitionToken
                || $second instanceof OrderToken
                || $second instanceof RowsToken
                || $second instanceof RangeToken
                || $second instanceof GroupsToken
                || $second instanceof BetweenToken
                || $second instanceof ExcludeToken
                || $second instanceof RightParenToken
            )
        ) {
            $base = $this->parseName();
        }

        while (true) {
            $token = $this->peek();

            if ($token instanceof PartitionToken) {
                $this->advance();
                $this->expect(ByToken::class);
                $partitionBy[] = $this->parseExpr();

                while ($this->peek() instanceof CommaToken) {
                    $this->advance();
                    $partitionBy[] = $this->parseExpr();
                }
            } elseif ($token instanceof OrderToken) {
                $this->advance();
                $this->expect(ByToken::class);
                $orderBy = $this->parseSortItems();
            } elseif ($token instanceof RightParenToken) {
                break;
            } else {
                $frame = $this->parseFrame();
                break;
            }
        }

        $rp = $this->expect(RightParenToken::class);

        return new WindowSpec(
            base: $base,
            partitionBy: $partitionBy,
            orderBy: $orderBy,
            frame: $frame,
            start: $lp->start,
            end: $rp->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseFrame(): Frame
    {
        $startTok = $this->peek();

        if ($startTok === null) {
            throw $this->error('unexpected end of input');
        }

        $kind = null;

        if ($startTok instanceof RangeToken) {
            $this->advance();
            $kind = FrameKind::Range;
        } elseif ($startTok instanceof RowsToken) {
            $this->advance();
            $kind = FrameKind::Rows;
        } elseif ($startTok instanceof GroupsToken) {
            $this->advance();
            $kind = FrameKind::Groups;
        }

        if ($this->peek() instanceof BetweenToken) {
            $this->advance();
            $bound = $this->parseFrameBound();
            $this->expect(AndToken::class);
            $end = $this->parseFrameBound();
        } else {
            $bound = $this->parseFrameBound();
            $end = null;
        }

        $exclude = null;
        $excludeEnd = null;

        if ($this->peek() instanceof ExcludeToken) {
            $this->advance();
            $token = $this->advance();
            $excludeEnd = $token->end;

            if ($token instanceof NoToken) {
                $excludeEnd = $this->expect(OthersToken::class)->end;
                $exclude = FrameExclude::NoOthers;
            } elseif ($token instanceof AllToken) {
                $exclude = FrameExclude::NoOthers;
            } elseif ($token instanceof CurrentToken) {
                $excludeEnd = $this->expect(RowToken::class)->end;
                $exclude = FrameExclude::CurrentRow;
            } elseif ($token instanceof GroupToken) {
                $exclude = FrameExclude::Group;
            } elseif ($token instanceof TiesToken) {
                $exclude = FrameExclude::Ties;
            }
        }

        $endOffset = $bound->end;

        if ($end !== null) {
            $endOffset = $end->end;
        }

        if ($excludeEnd !== null) {
            $endOffset = $excludeEnd;
        }

        return new Frame(
            kind: $kind,
            start: $bound,
            end: $end,
            exclude: $exclude,
            startOffset: $startTok->start,
            endOffset: $endOffset,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseFrameBound(): FrameBound
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if ($token instanceof UnboundedToken) {
            $this->advance();
            $dir = $this->advance();
            $last = $dir;

            $kind = match (true) {
                $dir instanceof FollowingToken
                    => FrameBoundKind::UnboundedFollowing,
                $dir instanceof PrecedingToken
                    => FrameBoundKind::UnboundedPreceding,
                default => throw $this->error(
                    'expected PRECEDING or FOLLOWING',
                    $dir,
                ),
            };

            return new FrameBound(
                kind: $kind,
                expr: null,
                start: $token->start,
                end: $last->end,
            );
        }

        if ($token instanceof CurrentToken) {
            $this->advance();
            $last = $this->expect(RowToken::class);

            return new FrameBound(
                kind: FrameBoundKind::CurrentRow,
                expr: null,
                start: $token->start,
                end: $last->end,
            );
        }

        $expr = $this->parseExpr();
        $dir = $this->advance();

        $kind = match (true) {
            $dir instanceof FollowingToken => FrameBoundKind::ExprFollowing,
            $dir instanceof PrecedingToken => FrameBoundKind::ExprPreceding,
            default => throw $this->error(
                'expected PRECEDING or FOLLOWING',
                $dir,
            ),
        };

        return new FrameBound(
            kind: $kind,
            expr: $expr,
            start: $expr->start,
            end: $dir->end,
        );
    }

    /**
     * @return list<SortItem>
     *
     * @throws ParseError
     */
    private function parseSortItems(): array
    {
        $items = [$this->parseSortItem()];

        while ($this->peek() instanceof CommaToken) {
            $this->advance();
            $items[] = $this->parseSortItem();
        }

        return $items;
    }

    /**
     * @throws ParseError
     */
    private function parseSortItem(): SortItem
    {
        $start = $this->peek();

        if ($start === null) {
            throw $this->error('unexpected end of input');
        }

        $expr = $this->parseExpr();
        $order = null;
        $nulls = null;
        $last = $expr;

        $token = $this->peek();

        if ($token instanceof AscToken) {
            $last = $this->advance();
            $order = SortOrder::Asc;
        } elseif ($token instanceof DescToken) {
            $last = $this->advance();
            $order = SortOrder::Desc;
        }

        $token = $this->peek();

        if ($token instanceof NullsToken) {
            $this->advance();
            $token = $this->peek();

            if ($token instanceof FirstToken) {
                $last = $this->advance();
                $nulls = SortNulls::First;
            } elseif ($token instanceof LastToken) {
                $last = $this->advance();
                $nulls = SortNulls::Last;
            } else {
                throw $this->error('expected FIRST or LAST after NULL', $token);
            }
        }

        return new SortItem(
            expr: $expr,
            order: $order,
            nulls: $nulls,
            start: $start->start,
            end: $last->end,
        );
    }

    /**
     * LIMIT count [ , count | OFFSET count ].
     *
     * @throws ParseError
     */
    private function parseLimit(): Limit
    {
        $kw = $this->advance();
        $count = $this->parseExpr();
        $offset = null;

        $token = $this->peek();

        if ($token instanceof CommaToken || $token instanceof OffsetToken) {
            $this->advance();
            $offset = $this->parseExpr();
        }

        return new Limit(
            count: $count,
            offset: $offset,
            start: $kw->start,
            end: ($offset ?? $count)->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function finishSelectItem(
        AbstractExpr $expr,
        int $start,
    ): SelectItem {
        $alias = null;

        if ($this->peek() instanceof AsToken) {
            $this->advance();
            $alias = $this->parseName();
        } elseif ($this->isName($this->peek())) {
            $alias = $this->parseName();
        }

        return new SelectItem(
            expr: $expr,
            starTable: null,
            alias: $alias,
            start: $start,
            end: ($alias ?? $expr)->end,
        );
    }

    /**
     * @return list<FromTerm>
     *
     * @throws ParseError
     */
    private function parseFrom(): array
    {
        if (!$this->peek() instanceof FromToken) {
            return [];
        }

        $this->advance();

        return $this->parseFromTerms();
    }

    /**
     * @return list<FromTerm>
     *
     * @throws ParseError
     */
    private function parseFromTerms(): array
    {
        $terms = [$this->parseFromTerm()];

        $token = $this->peek();
        /** @var JoinType $type */
        $type = JoinType::Inner;
        $on = null;
        $using = [];

        while ($token instanceof CommaToken || $this->isJoinStart($token)) {
            if ($token instanceof CommaToken) {
                $this->advance();
                $type = JoinType::Comma;
                $joinEnd = $token;
            } else {
                [$type, $token, $joinEnd] = $this->parseJoinKw();
            }

            $term = $this->parseFromTerm();
            $jTok = $this->peek();

            if ($jTok instanceof OnToken) {
                if ($type === JoinType::Natural || $type === JoinType::Cross) {
                    throw $this->error(
                        "{$type->value} join cannot have an ON clause",
                        $jTok,
                    );
                }

                $this->advance();
                $on = $this->parseExpr();
                $joinEnd = $on;
            } elseif ($jTok instanceof UsingToken) {
                $this->advance();
                $this->expect(LeftParenToken::class);

                $using = [];
                $name = $this->parseName();
                $using[] = $name;

                while ($this->peek() instanceof CommaToken) {
                    $this->advance();
                    $name = $this->parseName();
                    $using[] = $name;
                }

                $joinEnd = $this->expect(RightParenToken::class);
            }

            $join = new Join(
                type: $type,
                on: $on,
                using: $using,
                start: $token->start,
                end: $joinEnd->end,
            );
            $terms[] = new FromTerm(
                source: $term->source,
                alias: $term->alias,
                indexHint: $term->indexHint,
                join: $join,
                start: $term->start,
                end: \max($term->end, $join->end),
            );

            $token = $this->peek();
        }

        return $terms;
    }

    /**
     * Consumes the join keywords up to and including JOIN.
     * The ON/USING clause belongs after the right-hand term and is parsed by the caller.
     *
     * @return array{0: JoinType, 1: AbstractToken, 2: AbstractToken} type, first token, last token
     *
     * @throws ParseError
     */
    private function parseJoinKw(): array
    {
        $startTok = $this->peek();

        if ($startTok === null) {
            throw $this->error('unexpected end of input');
        }

        $type = JoinType::Inner;

        $token = $this->peek();

        if ($token instanceof JoinKeywordToken) {
            $word = \strtoupper($token->text);
            $this->advance();

            if ($word === 'CROSS') {
                $type = JoinType::Cross;
            } elseif ($word === 'NATURAL') {
                $type = JoinType::Natural;
            } elseif ($word === 'LEFT') {
                $type = JoinType::Left;
            } elseif ($word === 'RIGHT') {
                $type = JoinType::Right;
            } elseif ($word === 'FULL') {
                $type = JoinType::Full;
            }

            $outer = $this->peek();

            if (
                $outer instanceof JoinKeywordToken
                && \strtoupper($outer->text) === 'OUTER'
            ) {
                $this->advance();
            }
        }

        $last = $this->expect(JoinToken::class);

        return [$type, $startTok, $last];
    }

    /**
     * @throws ParseError
     */
    private function parseFromTerm(): FromTerm
    {
        $source = $this->parseFromSource();
        $alias = null;
        $token = $this->peek();

        if ($token instanceof AsToken) {
            $this->advance();
            $alias = $this->parseName();
        } elseif (
            $this->isName($token) && !$token instanceof JoinKeywordToken
        ) {
            $alias = $this->parseName();
        }

        $indexHint = $this->parseIndexHint();

        $end = $source->end;

        if ($alias !== null) {
            $end = $alias->end;
        }

        if ($indexHint !== null) {
            $end = $indexHint->end;
        }

        return new FromTerm(
            source: $source,
            alias: $alias,
            indexHint: $indexHint,
            join: null,
            start: $source->start,
            end: $end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseFromSource(): FromSource
    {
        $token = $this->peek();

        if ($token instanceof LeftParenToken) {
            if ($this->peekAt(1) instanceof SelectToken) {
                $lp = $this->advance();
                $select = $this->parseSelect();
                $rp = $this->expect(RightParenToken::class);

                return new FromSource(
                    name: null,
                    db: null,
                    funcArgs: [],
                    select: $select,
                    parenTerms: [],
                    start: $lp->start,
                    end: $rp->end,
                );
            }

            $lp = $this->advance();
            $terms = $this->parseFromTerms();
            $rp = $this->expect(RightParenToken::class);

            return new FromSource(
                name: null,
                db: null,
                funcArgs: [],
                select: null,
                parenTerms: $terms,
                start: $lp->start,
                end: $rp->end,
            );
        }

        $name = $token instanceof JoinKeywordToken
        && !$this->isJoinStart($token)
            ? $this->parseKeywordName($token)
            : $this->parseName();
        $db = null;

        if (
            $this->peek() instanceof DotToken
            && $this->isName($this->peekAt(1))
        ) {
            $this->advance();
            $db = $name;
            $name = $this->parseName();
        }

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();
            $args = [];

            if (!$this->peek() instanceof RightParenToken) {
                $args[] = $this->parseExpr();

                while ($this->peek() instanceof CommaToken) {
                    $this->advance();
                    $args[] = $this->parseExpr();
                }
            }

            $rp = $this->expect(RightParenToken::class);

            return new FromSource(
                name: $name,
                db: $db,
                funcArgs: $args,
                select: null,
                parenTerms: [],
                start: ($db ?? $name)->start,
                end: $rp->end,
            );
        }

        return new FromSource(
            name: $name,
            db: $db,
            funcArgs: [],
            select: null,
            parenTerms: [],
            start: ($db ?? $name)->start,
            end: $name->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseSubquery(): Subquery
    {
        $lp = $this->advance();
        $select = $this->parseSelect();
        $rp = $this->expect(RightParenToken::class);

        return new Subquery(select: $select, start: $lp->start, end: $rp->end);
    }

    /**
     * @throws ParseError
     */
    private function parseCase(): CaseExpr
    {
        $kw = $this->advance();
        $operand = null;

        $token = $this->peek();

        if (!$token instanceof WhenToken) {
            $operand = $this->parseExpr();
            $token = $this->peek();
        }

        $whens = [];

        while ($token instanceof WhenToken) {
            $this->advance();
            $cond = $this->parseExpr();
            $this->expect(ThenToken::class);
            $result = $this->parseExpr();

            $whens[] = new When(
                cond: $cond,
                result: $result,
                start: $token->start,
                end: $result->end,
            );

            $token = $this->peek();
        }

        $elseExpr = null;

        if ($token instanceof ElseToken) {
            $this->advance();
            $elseExpr = $this->parseExpr();
        }

        $endTok = $this->expect(EndToken::class);

        return new CaseExpr(
            operand: $operand,
            whens: $whens,
            elseExpr: $elseExpr,
            start: $kw->start,
            end: $endTok->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseCast(): Cast
    {
        $kw = $this->advance();
        $this->expect(LeftParenToken::class);
        $expr = $this->parseExpr();
        $this->expect(AsToken::class);
        $type = $this->parseTypeName();
        $rp = $this->expect(RightParenToken::class);

        return new Cast(
            expr: $expr,
            type: $type,
            start: $kw->start,
            end: $rp->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseTypeName(): TypeName
    {
        $name = $this->advance();
        $precision = null;
        $scale = null;
        $last = $name;

        // Multi-word type names (e.g. DOUBLE PRECISION).
        while (
            $this->peek() instanceof IdentifierToken
            || $this->peek() instanceof StringToken
        ) {
            $last = $this->advance();
        }

        if ($this->peek() instanceof LeftParenToken) {
            $this->advance();
            $intTok = $this->expect(IntegerToken::class);
            $precision = (int) $intTok->text;

            if ($this->peek() instanceof CommaToken) {
                $this->advance();
                $intTok2 = $this->expect(IntegerToken::class);
                $scale = (int) $intTok2->text;
            }

            $last = $this->expect(RightParenToken::class);
        }

        return new TypeName(
            raw: \substr($this->sql, $name->start, $last->end - $name->start),
            precision: $precision,
            scale: $scale,
            start: $name->start,
            end: $last->end,
        );
    }

    /**
     * Integer literal, or a float when the lexer split a trailing dot
     * ('1.', '1.e5').
     *
     * @throws ParseError
     */
    private function parseInteger(
        #[\SensitiveParameter]
        IntegerToken $token,
    ): AbstractExpr {
        $next = $this->peekAt(1);

        if ($next instanceof DotToken) {
            $this->advance();
            $this->advance();
            $text = $token->text . '.';
            $end = $next->end;

            $after = $this->peek();

            if (
                $after instanceof IdentifierToken
                && \preg_match('/^[eE][+-]?[0-9]+$/', $after->text) === 1
            ) {
                $this->advance();
                $text .= $after->text;
                $end = $after->end;
            }

            return new FloatLiteral(
                value: $text,
                start: $token->start,
                end: $end,
            );
        }

        return $this->parseIntegerLiteral($token);
    }

    /**
     * Underscore-bearing number: every underscore must sit between two
     * digits, then the underscores are stripped and the value dispatched
     * as hex/decimal integer or float.
     *
     * @throws ParseError
     */
    private function parseNumberWithSeparators(): AbstractExpr
    {
        $token = $this->advance();
        $text = $token->text;

        if (\preg_match('/^_|_$|__|_[._eE+\-]|[._eE+\-]_/', $text) === 1) {
            throw $this->error('malformed number', $token);
        }

        $text = \str_replace('_', '', $text);

        if (\preg_match('/^0[xX][0-9A-Fa-f]+$/', $text) === 1) {
            return new IntegerLiteral(
                value: (string) \hexdec($text),
                start: $token->start,
                end: $token->end,
            );
        }

        if (\strpbrk($text, '.eE') !== false) {
            return new FloatLiteral(
                value: $text,
                start: $token->start,
                end: $token->end,
            );
        }

        return new IntegerLiteral(
            value: $text,
            start: $token->start,
            end: $token->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseIntegerLiteral(
        #[\SensitiveParameter]
        IntegerToken $token,
    ): IntegerLiteral {
        $this->advance();

        $value = $token->text;

        if (\preg_match('/^0[xX][0-9A-Fa-f]+$/', $value) === 1) {
            $value = (string) \hexdec($value);
        }

        return new IntegerLiteral(
            value: $value,
            start: $token->start,
            end: $token->end,
        );
    }

    private function peekAt(int $offset): ?AbstractToken
    {
        return $this->tokens[$this->pos + $offset] ?? null;
    }

    /**
     * Keyword tokens that are never legal names (engine-verified for 3.54).
     *
     * @var list<class-string<AbstractKeywordToken>>
     */
    private const array NEVER_NAME = [
        AddToken::class,
        AllToken::class,
        AlterToken::class,
        AndToken::class,
        AsToken::class,
        AutoincrementToken::class,
        BetweenToken::class,
        CaseToken::class,
        CheckToken::class,
        CollateToken::class,
        CommitToken::class,
        ConstraintToken::class,
        CreateToken::class,
        DefaultToken::class,
        DeferrableToken::class,
        DeleteToken::class,
        DistinctToken::class,
        DropToken::class,
        ElseToken::class,
        EscapeToken::class,
        ExceptToken::class,
        ExistsToken::class,
        ForeignToken::class,
        FromToken::class,
        GroupToken::class,
        HavingToken::class,
        InToken::class,
        IndexToken::class,
        InsertToken::class,
        IntersectToken::class,
        IntoToken::class,
        IsToken::class,
        IsnullToken::class,
        JoinToken::class,
        LimitToken::class,
        NotToken::class,
        NothingToken::class,
        NotnullToken::class,
        NullToken::class,
        OnToken::class,
        OrToken::class,
        OrderToken::class,
        PrimaryToken::class,
        ReferencesToken::class,
        ReturningToken::class,
        SelectToken::class,
        SetToken::class,
        TableToken::class,
        ThenToken::class,
        ToToken::class,
        TransactionToken::class,
        UnionToken::class,
        UniqueToken::class,
        UpdateToken::class,
        UsingToken::class,
        ValuesToken::class,
        WhenToken::class,
        WhereToken::class,
    ];

    /**
     * Whether the token is a legal name in alias / table / column-name /
     * pragma-name position: an identifier (quoted or not), a string
     * literal, or any keyword not in NEVER_NAME.
     */
    private function isName(#[\SensitiveParameter] ?AbstractToken $token): bool
    {
        if (
            $token instanceof IdentifierToken
            || $token instanceof DoubleQuotedToken
            || $token instanceof BackquotedToken
            || $token instanceof BracketToken
            || $token instanceof StringToken
        ) {
            return true;
        }

        return $token instanceof AbstractKeywordToken
        && !$token instanceof WindowToken
        && !$token instanceof OverToken
        && !$token instanceof FilterToken
        && !\in_array($token::class, self::NEVER_NAME, true);
    }

    /**
     * Whether the token can start a bare name in an expression position
     * (column reference or call name). CAST / CURRENT_* are unreachable
     * here (parsed as their expression forms first); RAISE is excluded
     * because it is a legal alias / column name but never a call name.
     */
    private function isExprName(
        #[\SensitiveParameter]
        ?AbstractToken $token,
    ): bool {
        return $this->isName($token) && !$token instanceof RaiseToken;
    }

    /**
     * Whether the token starts a join clause (a bare join keyword only
     * counts when it is actually followed by JOIN).
     */
    private function isJoinStart(
        #[\SensitiveParameter]
        ?AbstractToken $token,
    ): bool {
        if ($token === null) {
            return false;
        }

        if ($token instanceof JoinToken) {
            return true;
        }

        if (!$token instanceof JoinKeywordToken) {
            return false;
        }

        $word = \strtoupper($token->text);

        if ($word === 'CROSS' || $word === 'NATURAL') {
            return $this->peekAt(1) instanceof JoinToken;
        }

        if (
            $word === 'LEFT'
            || $word === 'RIGHT'
            || $word === 'FULL'
            || $word === 'INNER'
        ) {
            $next = $this->peekAt(1);

            if ($next instanceof JoinToken) {
                return true;
            }

            $outer = $this->peekAt(2);

            return (
                $next instanceof JoinKeywordToken
                && \strtoupper($next->text) === 'OUTER'
                && $outer instanceof JoinToken
            );
        }

        return false;
    }

    /**
     * @throws ParseError
     */
    private function parseName(): Name
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        if (!$this->isName($token)) {
            throw $this->error('expected name', $token);
        }

        $this->advance();

        $quoted =
            $token instanceof DoubleQuotedToken
            || $token instanceof BackquotedToken
            || $token instanceof BracketToken
            || $token instanceof StringToken;
        $text = $token->text;

        if ($quoted) {
            $text = \str_replace("''", "'", \substr($text, 1, -1));
        }

        return new Name(
            text: $text,
            quoted: $quoted,
            start: $token->start,
            end: $token->end,
        );
    }

    private function peek(): ?AbstractToken
    {
        return $this->tokens[$this->pos] ?? null;
    }

    private function advance(): AbstractToken
    {
        $token = $this->peek();

        if ($token === null) {
            throw $this->error('unexpected end of input');
        }

        $this->pos++;

        return $token;
    }

    /**
     * @template T of AbstractToken
     *
     * @param class-string<T> $class
     *
     * @throws ParseError
     */
    private function expect(string $class): AbstractToken
    {
        $token = $this->advance();

        if (!$token instanceof $class) {
            throw $this->error(
                \sprintf(
                    'expected %s, got %s',
                    $this->keyword($class),
                    \strtolower(new \ReflectionClass($token)->getShortName()),
                ),
                $token,
            );
        }

        return $token;
    }

    /**
     * @throws ParseError
     */
    private function expectEof(): void
    {
        $token = $this->peek();

        if ($token !== null) {
            throw $this->error('unexpected trailing input', $token);
        }
    }

    /**
     * @param class-string<AbstractToken> $class
     */
    private function keyword(string $class): string
    {
        return \strtolower(new \ReflectionClass($class)->getShortName());
    }

    /**
     * @throws ParseError
     */
    private function error(
        string $what,
        #[\SensitiveParameter]
        ?AbstractToken $token = null,
    ): ParseError {
        $offset = $token?->start;

        if ($offset === null) {
            $last = $this->tokens[\count($this->tokens) - 1] ?? null;
            $offset = $last->end ?? 0;
        }

        return new ParseError($what, $offset, $token?->text);
    }
}
