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
        $task = $this->request('POST', '/tasks', ['title' => 'Write tests', 'authorName' => 'Alex']);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Write tests', $task['title']);
        self::assertSame('Alex', $task['authorName']);
        self::assertFalse($task['done']);
        self::assertSame([$task], $this->request('GET', '/tasks'));
    }

    public function testTaskCanBeCompleted(): void
    {
        $task = $this->request('POST', '/tasks', ['title' => 'Write tests', 'authorName' => 'Alex']);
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

    public function testTaskCanBeReadById(): void
    {
        $task = $this->request('POST', '/tasks', ['title' => 'Write tests', 'authorName' => 'Alex']);
        self::assertSame($task, $this->request('GET', '/tasks/'.$task['id']));
        self::assertResponseIsSuccessful();
        $this->request('POST', '/tasks/'.$task['id'].'/complete');
        self::assertTrue($this->request('GET', '/tasks/'.$task['id'])['done']);
    }

    #[DataProvider('unknownIds')]
    public function testUnknownTaskIdGives404(string $id): void
    {
        $this->request('GET', '/tasks/'.$id);
        self::assertResponseStatusCodeSame(404);
    }

    /** @return iterable<string, array{string}> */
    public static function unknownIds(): iterable
    {
        yield 'unknown' => ['999999'];
        yield 'letters' => ['abc'];
        yield 'digit and letter' => ['1a'];
        yield 'negative' => ['-1'];
        yield 'decimal' => ['1.5'];
        yield 'very large' => ['99999999999999999999999999'];
    }

    #[DataProvider('invalidTitles')]
    public function testInvalidTitleIsRefused(string $title): void
    {
        $this->request('POST', '/tasks', ['title' => $title, 'authorName' => 'Alex']);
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

    /** @param array<string, mixed> $body */
    #[DataProvider('invalidAuthorNames')]
    public function testInvalidAuthorNameIsRefused(array $body): void
    {
        $this->request('POST', '/tasks', ['title' => 'Write tests'] + $body);
        self::assertResponseStatusCodeSame(422);
        self::assertSame([], $this->request('GET', '/tasks'));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidAuthorNames(): iterable
    {
        yield 'missing' => [[]];
        yield 'empty' => [['authorName' => '']];
        yield 'only spaces' => [['authorName' => '   ']];
        yield 'too long' => [['authorName' => str_repeat('a', 129)]];
        yield 'number' => [['authorName' => 123]];
        yield 'array' => [['authorName' => ['a']]];
        yield 'null' => [['authorName' => null]];
    }

    public function testAuthorNameOf128CharactersIsAccepted(): void
    {
        $name = str_repeat('a', 128);
        $task = $this->request('POST', '/tasks', ['title' => 'Write tests', 'authorName' => $name]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame($name, $task['authorName']);
        self::assertSame($name, $this->request('GET', '/tasks')[0]['authorName']);
    }

    public function testOuterSpacesAreTrimmedAndInnerSpacesKept(): void
    {
        $task = $this->request('POST', '/tasks', ['title' => '  Write  tests  ', 'authorName' => ' Alex ']);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Write  tests', $task['title']);
        self::assertSame('Alex', $task['authorName']);
        self::assertSame([$task], $this->request('GET', '/tasks'));
    }

    public function testLengthLimitsApplyToTrimmedValues(): void
    {
        $title = str_repeat('a', 255);
        $name = str_repeat('b', 128);
        $task = $this->request('POST', '/tasks', ['title' => " $title ", 'authorName' => " $name "]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame($title, $task['title']);
        self::assertSame($name, $task['authorName']);

        $this->request('POST', '/tasks', ['title' => ' '.str_repeat('a', 256).' ', 'authorName' => 'Alex']);
        self::assertResponseStatusCodeSame(422);
        $this->request('POST', '/tasks', ['title' => 'Write tests', 'authorName' => ' '.str_repeat('b', 129).' ']);
        self::assertResponseStatusCodeSame(422);
    }

    public function testListCanBeFilteredByDone(): void
    {
        $a = $this->request('POST', '/tasks', ['title' => 'A', 'authorName' => 'Alex']);
        $b = $this->request('POST', '/tasks', ['title' => 'B', 'authorName' => 'Alex']);
        $c = $this->request('POST', '/tasks', ['title' => 'C', 'authorName' => 'Alex']);
        $b = $this->request('POST', '/tasks/'.$b['id'].'/complete');

        self::assertSame([$a, $b, $c], $this->request('GET', '/tasks'));
        self::assertSame([$b], $this->request('GET', '/tasks?done=true'));
        self::assertSame([$a, $c], $this->request('GET', '/tasks?done=false'));
    }

    #[DataProvider('invalidDoneValues')]
    public function testInvalidDoneFilterIsRefused(string $query): void
    {
        $response = $this->request('GET', '/tasks?'.$query);
        self::assertResponseStatusCodeSame(400);
        self::assertSame(['error' => 'Parameter "done" must be "true" or "false".'], $response);
    }

    public static function invalidDoneValues(): iterable
    {
        yield 'maybe' => ['done=maybe'];
        yield 'empty' => ['done='];
        yield 'one' => ['done=1'];
        yield 'zero' => ['done=0'];
        yield 'uppercase' => ['done=TRUE'];
        yield 'array' => ['done[]=true'];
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
