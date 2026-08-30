<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteToolkit\Lexer\Token;

final class StatementStart
{
    private function __construct() {}

    public static function of(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ?StateInterface {
        return match ($kind) {
            Token::KIND_SELECT => new SelectCoreStart(
                new SelectContext($start),
                $end,
            ),
            Token::KIND_BEGIN => new BeginStart($start, $end),
            Token::KIND_COMMIT, Token::KIND_END => new CommitStart(
                $start,
                $end,
            ),
            Token::KIND_ROLLBACK => new RollbackStart($start, $end),
            Token::KIND_SAVEPOINT => new SavepointStart($start, $end),
            Token::KIND_RELEASE => new ReleaseStart($start, $end),
            Token::KIND_VACUUM => new VacuumStart($start, $end),
            Token::KIND_ANALYZE => new AnalyzeStart($start, $end),
            Token::KIND_REINDEX => new ReindexStart($start, $end),
            Token::KIND_ATTACH => new AttachStart($start, $end),
            Token::KIND_DETACH => new DetachStart($start, $end),
            Token::KIND_EXPLAIN => new ExplainStart($start, $end),
            Token::KIND_DROP => new DropStart($start, $end),
            Token::KIND_PRAGMA => new PragmaStart($start, $end),
            Token::KIND_ALTER => new AlterStart(new AlterContext($start), $end),
            Token::KIND_CREATE => new CreateStart(
                new CreateContext($start),
                $end,
            ),
            Token::KIND_WITH => new WithStart(
                new CteContext($start, new ParameterNumbering()),
                $end,
            ),
            Token::KIND_VALUES => ValuesQueryHost::begin(
                new ParameterNumbering(),
                $start,
                $end,
            ),
            Token::KIND_INSERT => new InsertStart(
                new InsertContext($start),
                $end,
            ),
            Token::KIND_REPLACE => new ReplaceStart(
                self::replaceContext($kind, $text, $start, $end),
                $end,
            ),
            Token::KIND_UPDATE => new UpdateStart(
                new UpdateContext($start),
                $end,
            ),
            Token::KIND_DELETE => new DeleteStart(
                new DeleteContext($start),
                $end,
            ),
            default => null,
        };
    }

    private static function replaceContext(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): InsertContext {
        $context = new InsertContext($start);
        $context->policy = new ConflictPolicy(
            kind: ConflictPolicyKind::Replace,
            start: $start,
            end: $end,
        );

        return $context;
    }
}
