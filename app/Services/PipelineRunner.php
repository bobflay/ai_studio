<?php

namespace App\Services;

use App\Models\PipelineRun;
use Symfony\Component\Process\Process;

/**
 * Bridges Laravel to the Python movie_gen engine. Runs the thin wrapper scripts
 * in studio/pipeline/ using the engine's virtualenv, from the engine root (so
 * `import movie_gen` and .env loading both work), and records each run.
 */
class PipelineRunner
{
    public function python(): string
    {
        return config('moviegen.python');
    }

    public function root(): string
    {
        return config('moviegen.root');
    }

    /**
     * Run a studio pipeline wrapper (e.g. "tts.py") with args, streaming output
     * into the given PipelineRun record. Returns the process exit code.
     */
    public function runWrapper(string $script, array $args, PipelineRun $run): int
    {
        $scriptPath = config('moviegen.pipeline').'/'.$script;
        $command = array_merge([$this->python(), $scriptPath], $args);

        $run->markRunning(implode(' ', $command));

        $process = new Process($command, $this->root(), [
            // The wrappers add the engine root to sys.path; keep PYTHONPATH too.
            'PYTHONPATH' => $this->root(),
            'PYTHONUNBUFFERED' => '1',
        ]);
        $process->setTimeout(1800); // long renders

        $log = '';
        $process->run(function ($type, $buffer) use (&$log) {
            $log .= $buffer;
        });

        $run->markDone($process->getExitCode() ?? 1, trim($log));

        return $process->getExitCode() ?? 1;
    }
}
