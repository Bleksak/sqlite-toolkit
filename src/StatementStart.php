<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class StatementStart
{
    private function __construct() {}

    public static function of(Token $token): ?StateInterface
    {
        return match ($token->kind) {
            Token::KIND_SELECT => new SelectCoreStart(
                new SelectContext($token->start),
                $token->end,
            ),
            Token::KIND_BEGIN => new BeginStart($token->start, $token->end),
            Token::KIND_COMMIT, Token::KIND_END => new CommitStart(
                $token->start,
                $token->end,
            ),
            Token::KIND_ROLLBACK => new RollbackStart(
                $token->start,
                $token->end,
            ),
            Token::KIND_SAVEPOINT => new SavepointStart(
                $token->start,
                $token->end,
            ),
            Token::KIND_RELEASE => new ReleaseStart($token->start, $token->end),
            Token::KIND_VACUUM => new VacuumStart($token->start, $token->end),
            Token::KIND_ANALYZE => new AnalyzeStart($token->start, $token->end),
            Token::KIND_REINDEX => new ReindexStart($token->start, $token->end),
            Token::KIND_ATTACH => new AttachStart($token->start, $token->end),
            Token::KIND_DETACH => new DetachStart($token->start, $token->end),
            Token::KIND_EXPLAIN => new ExplainStart($token->start, $token->end),
            Token::KIND_DROP => new DropStart($token->start, $token->end),
            Token::KIND_PRAGMA => new PragmaStart($token->start, $token->end),
            Token::KIND_ALTER => new AlterStart(
                new AlterContext($token->start),
                $token->end,
            ),
            Token::KIND_CREATE => new CreateStart(
                new CreateContext($token->start),
                $token->end,
            ),
            Token::KIND_WITH => new WithStart(
                new CteContext($token->start, new ParameterNumbering()),
                $token->end,
            ),
            Token::KIND_VALUES => ValuesQueryHost::begin(
                new ParameterNumbering(),
                $token->start,
                $token->end,
            ),
            Token::KIND_INSERT => new InsertStart(
                new InsertContext($token->start),
                $token->end,
            ),
            Token::KIND_REPLACE => new ReplaceStart(
                self::replaceContext($token),
                $token->end,
            ),
            Token::KIND_UPDATE => new UpdateStart(
                new UpdateContext($token->start),
                $token->end,
            ),
            Token::KIND_DELETE => new DeleteStart(
                new DeleteContext($token->start),
                $token->end,
            ),
            default => null,
        };
    }

    private static function replaceContext(Token $token): InsertContext
    {
        $context = new InsertContext($token->start);
        $context->policy = new ConflictPolicy(
            kind: ConflictPolicyKind::Replace,
            start: $token->start,
            end: $token->end,
        );

        return $context;
    }
}
