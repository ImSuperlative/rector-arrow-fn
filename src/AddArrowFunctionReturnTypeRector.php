<?php

declare(strict_types=1);

namespace ImSuperlative\RectorArrowFn;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Identifier;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\PHPStanStaticTypeMapper\Enum\TypeKind;
use Rector\Rector\AbstractRector;
use Rector\StaticTypeMapper\StaticTypeMapper;
use Rector\ValueObject\PhpVersionFeature;
use Rector\VersionBonding\Contract\MinPhpVersionInterface;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\ConfiguredCodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Same as Rector's AddArrowFunctionReturnTypeRector but allows excluding specific return types.
 *
 * Usage in rector.php:
 *   ->withConfiguredRule(AddArrowFunctionReturnTypeRector::class, [
 *       'exclude_types' => ['mixed', 'null'],
 *   ])
 */
final class AddArrowFunctionReturnTypeRector extends AbstractRector implements ConfigurableRectorInterface, MinPhpVersionInterface
{
    /** @var string[] */
    private array $excludeTypes = ['mixed'];

    public function __construct(
        private readonly StaticTypeMapper $staticTypeMapper,
    ) {}

    /**
     * @param  array{exclude_types?: string[]}  $configuration
     */
    public function configure(array $configuration): void
    {
        $this->excludeTypes = $configuration['exclude_types'] ?? ['mixed'];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Add known return type to arrow function, with configurable type exclusions', [
            new ConfiguredCodeSample(
                <<<'CODE_SAMPLE'
                fn () => [];
                CODE_SAMPLE,
                <<<'CODE_SAMPLE'
                fn (): array => [];
                CODE_SAMPLE,
                ['exclude_types' => ['mixed']],
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [ArrowFunction::class];
    }

    /**
     * @param  ArrowFunction  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node->returnType instanceof Node) {
            return null;
        }

        $type = $this->nodeTypeResolver->getNativeType($node->expr);

        if ($type->isVoid()->yes()) {
            return null;
        }

        $returnTypeNode = $this->staticTypeMapper->mapPHPStanTypeToPhpParserNode($type, TypeKind::RETURN);
        if (! $returnTypeNode instanceof Node) {
            return null;
        }

        if ($returnTypeNode instanceof Identifier && in_array($returnTypeNode->name, $this->excludeTypes, true)) {
            return null;
        }

        $node->returnType = $returnTypeNode;

        return $node;
    }

    public function provideMinPhpVersion(): int
    {
        return PhpVersionFeature::ARROW_FUNCTION;
    }
}
