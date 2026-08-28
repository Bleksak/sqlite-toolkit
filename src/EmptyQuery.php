<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The starting state: no tokens have been seen yet. A parse
 * that ends here is incomplete input.
 */
final class EmptyQuery implements StateInterface
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $statement = match ($token->kind) {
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

        if ($statement !== null) {
            return $statement;
        }

        // Not a statement: the input is a bare expression, which the
        // query builders parse to turn SQL fragments into nodes.
        return BareExpressionHost::begin()->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete(0);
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
