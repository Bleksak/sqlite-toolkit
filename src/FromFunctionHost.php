<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Call;
use Bleksak\SqliteToolkit\Ast\Name;

final readonly class FromFunctionHost implements CallHostInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        public FromListHostInterface $host,
        public array $terms,
        public ParameterNumbering $numbering,
        public ?JoinContext $join,
        public Name $name,
        public ?Name $db,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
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

    /** @param list<FromTermContext> $terms */
    public static function begin(
        FromListHostInterface $host,
        array $terms,
        ParameterNumbering $numbering,
        ?JoinContext $join,
        Name $name,
        ?Name $db,
        int $parenStart,
        int $parenEnd,
    ): ExpressionCallOpen {
        $stack = new ExpressionStack(
            new self($host, $terms, $numbering, $join, $name, $db),
            $numbering,
        );

        return new ExpressionCallOpen(
            $stack,
            $stack->openCallFrame($parenStart, new CallContext($name)),
            $parenEnd,
        );
    }
}
