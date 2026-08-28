<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The statement a first keyword starts.
 *
 * @internal
 */
final class StatementStart
{
    private function __construct() {}

    /**
     * The state $token starts, or null when it starts no statement.
     */
    public static function of(Token $token): ?StateInterface
    {
        return match ($token->kind) {
            TokenKind::Select => new SelectCoreStart(
                new SelectContext($token->start),
                $token->end,
            ),
            TokenKind::Begin => new BeginStart($token->start, $token->end),
            TokenKind::Commit, TokenKind::End => new CommitStart(
                $token->start,
                $token->end,
            ),
            TokenKind::Rollback => new RollbackStart(
                $token->start,
                $token->end,
            ),
            TokenKind::Savepoint => new SavepointStart(
                $token->start,
                $token->end,
            ),
            TokenKind::Release => new ReleaseStart($token->start, $token->end),
            TokenKind::Vacuum => new VacuumStart($token->start, $token->end),
            TokenKind::Analyze => new AnalyzeStart($token->start, $token->end),
            TokenKind::Reindex => new ReindexStart($token->start, $token->end),
            TokenKind::Attach => new AttachStart($token->start, $token->end),
            TokenKind::Detach => new DetachStart($token->start, $token->end),
            TokenKind::Explain => new ExplainStart($token->start, $token->end),
            TokenKind::Drop => new DropStart($token->start, $token->end),
            TokenKind::Pragma => new PragmaStart($token->start, $token->end),
            TokenKind::Alter => new AlterStart(
                new AlterContext($token->start),
                $token->end,
            ),
            TokenKind::Create => new CreateStart(
                new CreateContext($token->start),
                $token->end,
            ),
            TokenKind::With => new WithStart(
                new CteContext($token->start, new ParameterNumbering()),
                $token->end,
            ),
            TokenKind::Values => ValuesQueryHost::begin(
                new ParameterNumbering(),
                $token->start,
                $token->end,
            ),
            TokenKind::Insert => new InsertStart(
                new InsertContext($token->start),
                $token->end,
            ),
            TokenKind::Replace => new ReplaceStart(
                self::replaceContext($token),
                $token->end,
            ),
            TokenKind::Update => new UpdateStart(
                new UpdateContext($token->start),
                $token->end,
            ),
            TokenKind::Delete => new DeleteStart(
                new DeleteContext($token->start),
                $token->end,
            ),
            default => null,
        };
    }

    /** REPLACE is INSERT with the replace conflict policy. */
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
