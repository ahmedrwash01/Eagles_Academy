<?php

declare(strict_types=1);

namespace App\Modules\Content\Console;

use App\Modules\Content\Actions\PublishDueNews;
use Illuminate\Console\Command;

final class PublishScheduledNewsCommand extends Command
{
    protected $signature = 'content:publish-scheduled';

    protected $description = 'Publish scheduled news posts whose publish time has arrived';

    public function handle(PublishDueNews $action): int
    {
        $count = $action->handle();

        $this->info("Published {$count} scheduled news posts.");

        return self::SUCCESS;
    }
}
