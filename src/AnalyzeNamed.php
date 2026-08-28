<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Analyze;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A name of ANALYZE has been consumed. A dot makes it the
 * database and the next name the object; anything else settles it.
 */
final class AnalyzeNamed extends AbstractStatement
{
    public function __construct(
        /** Offset of the first keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The name read so far. */
        public Name $name,
        /** The database name, once a dot qualified it. */
        public ?Name $db = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Dot && $this->db === null) {
            return new AnalyzeDot($this->start, $token->end, $this->name);
        }

        if ($token->kind !== TokenKind::Semicolon) {
            throw StateMachine::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Analyze(
            name: $this->name,
            db: $this->db,
            start: $this->start,
            end: $this->end,
        );
    }
}
