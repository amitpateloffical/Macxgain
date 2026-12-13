<?php

namespace App\Console\Commands;

use App\Services\AiPredictionService;
use Illuminate\Console\Command;

class GenerateAiPredictions extends Command
{
    protected $signature = 'ai:generate-predictions {--force : Run even outside prediction window}';

    protected $description = 'Generate hybrid AI prediction tips for NIFTY and BANKNIFTY during market hours';

    public function handle(AiPredictionService $service): int
    {
        $force = (bool) $this->option('force');
        $this->info('Generating AI prediction tips' . ($force ? ' (force)' : '') . '...');

        $result = $service->generateTips($force);

        if (empty($result['success'])) {
            $this->warn($result['message'] ?? 'Skipped');
            return self::SUCCESS;
        }

        foreach ($result['tips'] ?? [] as $underlying => $tipResult) {
            $status = $tipResult['status'] ?? ($tipResult['success'] ? 'ok' : 'fail');
            $msg = $tipResult['message'] ?? '';
            $this->line("  {$underlying}: {$status}" . ($msg ? " — {$msg}" : ''));
        }

        $this->info('Done.');
        return self::SUCCESS;
    }
}
