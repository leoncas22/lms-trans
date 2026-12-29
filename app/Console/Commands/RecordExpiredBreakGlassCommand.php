<?php

namespace App\Console\Commands;

use App\Actions\Platform\RecordExpiredBreakGlass;
use Illuminate\Console\Command;

class RecordExpiredBreakGlassCommand extends Command
{
    protected $signature = 'break-glass:record-expired';

    protected $description = 'Write the end of expired break-glass access into the audit log.';

    public function handle(RecordExpiredBreakGlass $recordExpired): int
    {
        $this->line((string) $recordExpired->handle());

        return self::SUCCESS;
    }
}
