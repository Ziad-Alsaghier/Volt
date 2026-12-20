<?php

declare(strict_types=1);

/**
 * Child process for the two-process deduction test: boots the application exactly
 * like artisan would, deducts one session from the given member add-on, and exits
 * non-zero when the deduction is refused.
 *
 * Usage: php tests/Support/deduct_addon_session.php <member_addon_id>
 */

use App\Models\MemberAddon;
use App\Services\MemberAddonService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$id = (int) ($argv[1] ?? 0);

try {
    $addon = MemberAddon::query()->findOrFail($id);
    app(MemberAddonService::class)->deduct($addon, 1);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage().PHP_EOL);

    exit(1);
}

exit(0);
