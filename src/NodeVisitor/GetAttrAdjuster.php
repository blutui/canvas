<?php

namespace Blutui\Canvas\NodeVisitor;

use Blutui\Canvas\Node\GetAttrNode;
use Twig\Environment;
use Twig\Node\Expression\GetAttrExpression;
use Twig\Node\Node;
use Twig\NodeVisitor\NodeVisitorInterface;

class GetAttrAdjuster implements NodeVisitorInterface
{
	/**
	 * {@inheritdoc}
	 */
	public function enterNode(Node $node, Environment $env): Node
	{
		// Make sure this is a GetAttrExpression (an not subclass)
		if (GetAttrExpression::class !== get_class($node)) {
			return $node;
		}

		// Swap it with our custom GetAttrNode
		$nodes = [
			'node' => $node->getNode('node'),
			'attribute' => $node->getNode('attribute'),
		];

		if ($node->hasNode('arguments')) {
			$nodes['arguments'] = $node->getNode('arguments');
		}

		$attributes = [
			'type' => $node->getAttribute('type'),
			'is_defined_test' => $node->getAttribute('is_defined_test'),
			'ignore_strict_check' => $node->getAttribute('ignore_strict_check'),
			'optimizable' => $node->getAttribute('optimizable'),
		];

		return new GetAttrNode($nodes, $attributes, $node->getTemplateLine(), $node->getNodeTag());
	}

	public function leaveNode(Node $node, Environment $env): ?Node
	{
		return $node;
	}

	public function getPriority()
	{
		return 0;
	}
}
