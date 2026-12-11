<?php
// Point d'entrée unique : charge Composer (Flight), l'amorçage de l'application, puis lance Flight.
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/bootstrap.php';

Flight::start();
