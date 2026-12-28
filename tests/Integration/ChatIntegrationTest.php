<?php

namespace Mittwald\Symfony\AI\Platform\Bridge\Tests\Integration;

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

    public function testQwen4ChatCompletionReturnsText(): void
    {
        $platform = $this->createPlatform();

        $result = $platform->invoke(
            'Qwen4-35B-A3B-NVFP4',
            new MessageBag(Message::ofUser('Reply with exactly one word: pong')),
            // Thinking is on by default; switch it off so the small max_tokens
            // budget is spent on visible content instead of reasoning tokens.
            ['max_tokens' => 256, 'chat_template_kwargs' => ['reasoning_effort' => 'off']],
        )->getResult();

        self::assertInstanceOf(TextResult::class, $result);
        self::assertNotSame('', trim($result->getContent()));
    }

    public function testKolibriChatCompletionReturnsText(): void
    {
        $platform = $this->createPlatform();

        $result = $platform->invoke(
            'Kolibri-1.1',
            new MessageBag(Message::ofUser('Reply with exactly one word: pong')),
            // Thinking is on by default; switch it off so the small max_tokens
            // budget is spent on visible content instead of reasoning tokens.
            ['max_tokens' => 256, 'chat_template_kwargs' => ['enable_thinking' => false]],
        )->getResult();

        self::assertInstanceOf(TextResult::class, $result);
        self::assertNotSame('', trim($result->getContent()));
    }

    public function testDeepSeekChatCompletionReturnsText(): void
    {
        $platform = $this->createPlatform();

        $result = $platform->invoke(
            'DeepSeek-V4.1-Flash-1214',
            new MessageBag(Message::ofUser('Reply with exactly one word: pong')),
            // Thinking is on by default; switch it off so the small max_tokens
            // budget is spent on visible content instead of reasoning tokens.
            ['max_tokens' => 256, 'chat_template_kwargs' => ['reasoning_effort' => 'none']],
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
}
