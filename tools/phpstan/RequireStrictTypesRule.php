<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Scalar\LNumber;
use PhpParser\Node\Stmt\Declare_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FileNode>
 */
final class RequireStrictTypesRule implements Rule
{
    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        foreach ($node->getNodes() as $statement) {
            if (!$statement instanceof Declare_) {
                continue;
            }

            foreach ($statement->declares as $declaration) {
                if (
                    $declaration->key->toString() === 'strict_types'
                    && $declaration->value instanceof LNumber
                    && $declaration->value->value === 1
                ) {
                    return [];
                }
            }
        }

        return [
            RuleErrorBuilder::message('File must declare strict_types=1.')
                ->identifier('featureflag.missingStrictTypes')
                ->build(),
        ];
    }
}
