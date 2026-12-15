<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Console;

use Illuminate\Console\Command;
use Siberfx\AiSearch\Diagnostics\DiagnosticRunner;
use Siberfx\AiSearch\DTO\DiagnosticResult;

class CheckCommand extends Command
{
    protected $signature = 'ai-search:check {--json : Output machine-readable JSON}';

    protected $description = 'Run local diagnostics for AI search configuration and content';

    public function handle(DiagnosticRunner $runner): int
    {
        $results = $runner->run();
        $failed = collect($results)->contains(fn (DiagnosticResult $r) => $r->status === DiagnosticResult::FAIL);

        if ($this->option('json')) {
            $this->line(json_encode(
                array_map(fn (DiagnosticResult $r) => $r->toArray(), $results),
                JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
            ));

            return $failed ? self::FAILURE : self::SUCCESS;
        }

        foreach ($results as $result) {
            $label = match ($result->status) {
                DiagnosticResult::PASS => '<fg=green>PASS</>',
                DiagnosticResult::WARNING => '<fg=yellow>WARN</>',
                DiagnosticResult::FAIL => '<fg=red>FAIL</>',
                default => '<fg=gray>SKIP</>',
            };

            $this->line("{$label}  {$result->id}  {$result->message}");

            if ($result->remediation !== null && $result->status !== DiagnosticResult::PASS) {
                $this->line("      -> {$result->remediation}");
            }
        }

        $this->newLine();
        $this->line('Passing checks show configuration consistency only. They do not guarantee indexing, ranking or AI citations.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
