<?php

namespace App\Controllers;

class HelloController {
    public static function hello(): void
    {
        \Flight::response()->write('<p>Hello, World !</p>');
    }
}
