<?php

declare(strict_types=1);

use TwigCsFixer\Config\Config;
use TwigCsFixer\File\Finder;
use TwigCsFixer\Ruleset\Ruleset;
use TwigCsFixer\Standard\Symfony;
use TwigCsFixer\Standard\TwigCsFixer;

$ruleset = new Ruleset();
$ruleset->addStandard(new TwigCsFixer());
$ruleset->addStandard(new Symfony());

$config = new Config('Lares');
$config->setRuleset($ruleset);
// The Toolkit's files are pulled as upstream ships them, so they are not held to our style.
$config->setFinder(Finder::create()->in(dirname(__DIR__, levels: 2) . '/src')->exclude('Core/Toolkit'));
$config->setCacheFile(dirname(__DIR__, levels: 2) . '/var/cache/twig-cs-fixer.cache');

return $config;
