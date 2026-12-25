<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\SchoolSync;
use Illuminate\Console\Command;

class CheckSchools extends Command
{
    protected $signature = 'schools:check';

    protected $description = 'Ask every portal for its numbers and send switches it has not taken yet.';

    public function handle(SchoolSync $sync): int
    {
        foreach (School::orderBy('id')->get() as $school) {
            try {
                $ok = $sync->check($school);
                $this->line(($ok ? 'OK       ' : 'PROBLEM  ').$school->name.($ok ? '' : ': '.$school->problem));
            } catch (\Throwable $e) {
                report($e); // one school must not stop the others
                $this->error('ERROR    '.$school->name.': '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
