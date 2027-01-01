<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Json;

class HiddenState
{
    private int $secret = 0;

    public function reveal(): int
    {
        return $this->secret;
    }
}
