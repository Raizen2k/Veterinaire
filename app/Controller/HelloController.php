<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

class HelloController
{
    /** @var Engine */
    private $app;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function hello(): void
    {
        $this->app->response()->write('<p>Hello, World !</p>');
    }
}
