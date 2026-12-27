<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\NewTask;
use App\Entity\Task;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final readonly class TaskController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('/tasks', methods: ['GET'])]
    public function list(Request $request, TaskRepository $tasks): JsonResponse
    {
        $criteria = [];
        $query = $request->query->all();
        if (\array_key_exists('done', $query)) {
            if (!\is_string($query['done']) || !\in_array($query['done'], ['true', 'false'], true)) {
                return new JsonResponse(['error' => 'Parameter "done" must be "true" or "false".'], 400);
            }
            $criteria['done'] = 'true' === $query['done'];
        }

        return new JsonResponse($tasks->findBy($criteria, ['id' => 'ASC']));
    }

    #[Route('/tasks', methods: ['POST'])]
    public function create(#[MapRequestPayload] NewTask $new): JsonResponse
    {
        $task = new Task($new->title, $new->authorName);
        $this->entityManager->persist($task);
        $this->entityManager->flush();

        return new JsonResponse($task, 201);
    }

    #[Route('/tasks/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Task $task): JsonResponse
    {
        return new JsonResponse($task);
    }

    #[Route('/tasks/{id}/complete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function complete(Task $task): JsonResponse
    {
        $task->complete();
        $this->entityManager->flush();

        return new JsonResponse($task);
    }
}
