<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Task;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TaskControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        static::getContainer()->get(EntityManagerInterface::class)
            ->createQuery('DELETE FROM '.Task::class)
            ->execute();
    }

    public function testListIsEmptyAtTheBeginning(): void
    {
        self::assertSame([], $this->request('GET', '/tasks'));
        self::assertResponseIsSuccessful();
    }

    public function testCreatedTaskIsListed(): void
    {
        $task = $this->request('POST', '/tasks', ['title' => 'Write tests']);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Write tests', $task['title']);
        self::assertFalse($task['done']);
        self::assertSame([$task], $this->request('GET', '/tasks'));
    }

    public function testTaskCanBeCompleted(): void
    {
        $task = $this->request('POST', '/tasks', ['title' => 'Write tests']);
        $completed = $this->request('POST', '/tasks/'.$task['id'].'/complete');
        self::assertResponseIsSuccessful();
        self::assertSame(['done' => true] + $task, ['done' => $completed['done']] + $completed);
        self::assertTrue($this->request('GET', '/tasks')[0]['done']);
    }

    public function testUnknownTaskCannotBeCompleted(): void
    {
        $this->request('POST', '/tasks/999999/complete');
        self::assertResponseStatusCodeSame(404);
    }

    #[DataProvider('invalidTitles')]
    public function testInvalidTitleIsRefused(string $title): void
    {
        $this->request('POST', '/tasks', ['title' => $title]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame([], $this->request('GET', '/tasks'));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidTitles(): iterable
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['   '];
        yield 'too long' => [str_repeat('a', 256)];
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<mixed>
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $this->client->request($method, $path, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
