<?php

use App\Kernel;

require dirname(__DIR__) . '/config/bootstrap.php';

return function (array $context) {
    return new Kernel($context['APP_ENV'], filter_var($context['APP_DEBUG'], FILTER_VALIDATE_BOOL));
};
