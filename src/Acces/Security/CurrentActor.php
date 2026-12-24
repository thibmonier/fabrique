<?php

declare(strict_types=1);

namespace App\Acces\Security;

use App\Acces\Domain\Actor;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class CurrentActor
{
    public function __construct(private Security $security, private ActorFactory $factory) {}

    public function get(): ?Actor
    {
        return $this->factory->fromUser($this->security->getUser());
    }
}
