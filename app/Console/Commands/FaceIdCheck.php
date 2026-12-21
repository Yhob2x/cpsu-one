<?php

namespace App\Console\Commands;

use App\Integrations\FaceId\FaceIdException;
use App\Integrations\FaceId\FaceIdService;
use Illuminate\Console\Command;

/** Checks the FaceID settings and connection: the key is set, /health is ok, and an authenticated call works. */
class FaceIdCheck extends Command
{
    protected $signature = 'faceid:check';

    protected $description = 'Check the FaceID settings (.env) and connection';

    public function handle(FaceIdService $faceId): int
    {
        try {
            $faceId->assertConfigured();
            $health = $faceId->health();
            $this->info('Health: '.($health['status'] ?? 'unknown'));
            $this->info('Authenticated call OK: '.($faceId->count()['count'] ?? '?').' face(s) registered.');
        } catch (FaceIdException $e) {
            $this->error($e->getMessage().' (code '.$e->errorCode.($e->requestId ? ', request '.$e->requestId : '').')');

            return self::FAILURE;
        }

        return ($health['status'] ?? null) === 'ok' ? self::SUCCESS : self::FAILURE;
    }
}
