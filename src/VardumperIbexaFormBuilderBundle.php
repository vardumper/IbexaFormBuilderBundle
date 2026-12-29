<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use vardumper\IbexaFormBuilderBundle\DependencyInjection\IbexaFormBuilderExtension;

final class VardumperIbexaFormBuilderBundle extends Bundle
{
    public function getContainerExtension(): ExtensionInterface
    {
        return new IbexaFormBuilderExtension();
    }

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
