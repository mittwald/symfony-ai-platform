<?php

namespace Mittwald\Symfony\AI\Platform\Bridge\Tests\Integration;

use PHPUnit\Framework\Attributes\Group;
use Symfony\AI\Platform\Result\TextResult;

#[Group('integration')]
final class WhisperIntegrationTest extends AbstractIntegrationTestCase
{
    /**
     * The fixture is a short synthesized tone, not speech, so this only
     * verifies the request/response round-trip (multipart upload, auth,
     * response parsing) rather than transcription accuracy.
     */
    public function testTranscribeReturnsTextResult(): void
    {
        $platform = $this->createPlatform();

        $result = $platform->invoke('whisper-large-v3-turbo', __DIR__.'/fixtures/sample.wav')->getResult();

        self::assertInstanceOf(TextResult::class, $result);
    }

    public function testCohereTranscribeReturnsTextResult(): void
    {
        $platform = $this->createPlatform();

        $result = $platform->invoke('cohere-transcribe-2.0', __DIR__.'/fixtures/sample.wav')->getResult();

        self::assertInstanceOf(TextResult::class, $result);
    }

    public function testCohereTranscribeAliasReturnsTextResult(): void
    {
        $platform = $this->createPlatform();

        // cohere-transcribe-03-2026 is the documented alias that mittwald
        // proxies to cohere-transcribe-2.0.
        $result = $platform->invoke('cohere-transcribe-03-2026', __DIR__.'/fixtures/sample.wav')->getResult();

        self::assertInstanceOf(TextResult::class, $result);
    }
}
