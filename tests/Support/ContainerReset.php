<?php declare(strict_types=1);

namespace Tests\Support;

use STDW\Contract\Container\ContainerInterface;


final class ContainerReset
{
    public static function reset(): void
    {
        $container = container();

        foreach (['entries', 'resolved'] as $name) {
            $property = (new \ReflectionClass($container))->getProperty($name);
            $property->setAccessible(true);
            $property->setValue($container, []);
        }

        $container->singleton(ContainerInterface::class, fn () => $container);
    }
}
