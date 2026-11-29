<?php

declare(strict_types = 1);

namespace Spline\Http\Tests\Unit\Http\Factory;

use Spline\Http\Factory\ServerRequestCreatorFactory;
use Spline\Http\ServerRequestCreatorInterface;
use PHPUnit\Framework\TestCase;

class ServerRequestCreatorFactoryTest extends TestCase
{
    public function testCreate(): void
    {
        $creator = ServerRequestCreatorFactory::create();

        $this->assertInstanceOf(ServerRequestCreatorInterface::class, $creator);
    }
}
