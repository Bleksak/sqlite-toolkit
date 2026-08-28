<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Receives the argument list of a table-valued function in FROM. The
 * arguments have exactly the shape of a call's, so the call machinery
 * reads them and this host takes the arguments back out.
 *
 * @internal
 */
final readonly class FromFunctionHost implements CallHostInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        /** Where the finished list goes. */
        public FromListHostInterface $host,
        /** The terms completed so far. */
        public array $terms,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The join that attaches this term; null for the first. */
        public ?JoinContext $join,
        /** The function-name token. */
        public Token $name,
        /** The database-name token, if the function is qualified. */
        public ?Token $db,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        // An argument expression cannot end while the list is open,
        // so the call machinery always closes this host instead.
        throw new \LogicException(
            'unreachable: a FROM table function ends at its parenthesis',
        );
    }

    #[\Override]
    public function completeCall(Call $call): StateInterface
    {
        return FromSourceComplete::of(
            $this->host,
            $this->terms,
            $this->numbering,
            $this->join,
            FromSourceFactory::function(
                $this->name,
                $this->db,
                $call->args,
                $call->end,
            ),
        );
    }

    /**
     * Begins the argument list, the opening parenthesis consumed.
     *
     * @param list<FromTermContext> $terms
     */
    public static function begin(
        FromListHostInterface $host,
        array $terms,
        ParameterNumbering $numbering,
        ?JoinContext $join,
        Token $name,
        ?Token $db,
        Token $paren,
    ): ExpressionCallOpen {
        $stack = new ExpressionStack($numbering);

        $stack->openFrame(
            $paren->start,
            ExpressionFrameKind::CallArguments,
            call: new CallContext($name),
        );

        return new ExpressionCallOpen(
            $stack,
            new self($host, $terms, $numbering, $join, $name, $db),
            $paren->end,
        );
    }
}
