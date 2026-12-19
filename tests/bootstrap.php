<?php

declare(strict_types=1);

use Speicher210\FunctionalTestBundle\Test\Bootstrap\RunCommand;
use Speicher210\FunctionalTestBundle\Test\Bootstrap\TestEnvironment;

require dirname(__DIR__) . '/vendor/autoload.php';

// The test database is built by the migrations themselves, so the tests see what a fresh install has.
TestEnvironment::prepare(new RunCommand('doctrine:migrations:migrate'));
