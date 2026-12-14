<?php

namespace Mittwald\Symfony\AI\Platform\Bridge\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Result\Stream\Delta\TextDelta;
use Symfony\AI\Platform\Result\TextResult;

#[Group('integration')]
final class ChatIntegrationTest extends AbstractIntegrationTestCase
{
    public function testChatCompletionReturnsText(): void
    {
        $platform = $this->createPlatform();

        $result = $platform->invoke(
            'gpt-oss-120b',
            new MessageBag(Message::ofUser('Reply with exactly one word: pong')),
            // gpt-oss-120b is a reasoning model: a low budget can be entirely
            // consumed by hidden reasoning tokens before any visible content.
            ['max_tokens' => 200],
        )->getResult();

        self::assertInstanceOf(TextResult::class, $result);
        self::assertNotSame('', trim($result->getContent()));
    }

    public function testStreamingChatCompletionYieldsTextDeltas(): void
    {
        $platform = $this->createPlatform();

        $deferred = $platform->invoke(
            'gpt-oss-120b',
            new MessageBag(Message::ofUser('Count from one to three.')),
            ['stream' => true, 'max_tokens' => 200],
        );

        $chunks = [];
        foreach ($deferred->asStream() as $delta) {
            self::assertInstanceOf(TextDelta::class, $delta);
            $chunks[] = (string) $delta;
        }

        self::assertNotEmpty($chunks);
        self::assertNotSame('', trim(implode('', $chunks)));
    }

    /**
     * All three of these reasoning models think by default: with a small
     * max_tokens budget the hidden reasoning tokens can eat the whole budget
     * and the answer comes back with empty content (finish_reason "length"),
     * so each request disables the thinking phase with the option its model
     * documentation names.
     *
     * @return iterable<string, array{0: string, 1: array<string, array<string, string>>}>
     */
    public static function newChatModelProvider(): iterable
    {
        yield 'Qwen4-35B-A3B-NVFP4' => ['Qwen4-35B-A3B-NVFP4', ['chat_template_kwargs' => ['reasoning_effort' => 'off']]];
        yield 'Kolibri-1.1' => ['Kolibri-1.1', ['chat_template_kwargs' => ['reasoning_effort' => 'none']]];
        yield 'DeepSeek-V4.1-Flash-1017' => ['DeepSeek-V4.1-Flash-1017', ['chat_template_kwargs' => ['reasoning_effort' => 'none']]];
    }

    #[DataProvider('newChatModelProvider')]
    public function testNewChatModelCompletionReturnsText(string $modelName, array $options): void
    {
        $platform = $this->createPlatform();

        $result = $platform->invoke(
            $modelName,
            new MessageBag(Message::ofUser('Reply with exactly one word: pong')),
            ['max_tokens' => 500] + $options,
        )->getResult();

        self::assertInstanceOf(TextResult::class, $result);
        self::assertNotSame('', trim($result->getContent()));
    }
}
