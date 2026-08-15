<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

set_exception_handler(static function (Throwable $exception): void {
    Api::handle($exception);
});
