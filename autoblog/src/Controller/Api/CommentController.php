<?php

namespace App\Controller\Api;

use App\Entity\Comment;
use App\Entity\Post;
use App\Entity\User;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class CommentController extends AbstractController
{
    #[Route('/api/posts/{id}/comments', name: 'api_post_comments_index', methods: ['GET'])]
    public function index(Post $post, CommentRepository $commentRepository): JsonResponse
    {
        $comments = $commentRepository->findByPostOrderedByNewest($post->getId());

        $data = [];

        foreach ($comments as $comment) {
            $data[] = $this->formatComment($comment);
        }

        return $this->json($data);
    }

    #[Route('/api/posts/{id}/comments', name: 'api_post_comments_create', methods: ['POST'])]
    public function create(
        Post $post,
        Request $request,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'message' => 'Невірний JSON формат.'
            ], 400);
        }

        $content = trim((string) ($data['content'] ?? ''));

        $errors = [];

        if ($content === '') {
            $errors['content'][] = 'Текст коментаря є обов’язковим.';
        } elseif (mb_strlen($content) < 2) {
            $errors['content'][] = 'Коментар повинен містити мінімум 2 символи.';
        }

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        $comment = new Comment();
        $comment->setContent($content);
        $comment->setAuthor($user);
        $comment->setPost($post);
        $comment->setCreatedAt(new \DateTimeImmutable());

        $entityManager->persist($comment);
        $entityManager->flush();

        return $this->json([
            'message' => 'Коментар успішно додано.',
            'comment' => $this->formatComment($comment),
        ], 201);
    }

    #[Route('/api/admin/comments', name: 'api_admin_comments_index', methods: ['GET'])]
    public function adminIndex(
        Request $request,
        CommentRepository $commentRepository
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        if (!in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return $this->json([
                'message' => 'Доступ дозволений тільки адміністратору.'
            ], 403);
        }

        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, min(50, (int) $request->query->get('limit', 10)));
        $search = $request->query->get('search');

        $result = $commentRepository->findForAdmin($search, $page, $limit);

        $data = [];

        foreach ($result['items'] as $comment) {
            $data[] = $this->formatComment($comment);
        }

        return $this->json([
            'items' => $data,
            'pagination' => $result['pagination'],
        ]);
    }

    #[Route('/api/comments/{id}', name: 'api_comment_delete', methods: ['DELETE'])]
    public function delete(
        ?Comment $comment,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$comment) {
            return $this->json([
                'message' => 'Коментар не знайдено.'
            ], 404);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        if (!$this->canManageComment($user, $comment)) {
            return $this->json([
                'message' => 'У вас немає прав для видалення цього коментаря.'
            ], 403);
        }

        $entityManager->remove($comment);
        $entityManager->flush();

        return $this->json([
            'message' => 'Коментар успішно видалено.'
        ]);
    }

    private function canManageComment(User $user, Comment $comment): bool
    {
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        return $comment->getAuthor()?->getId() === $user->getId();
    }

    private function formatComment(Comment $comment): array
    {
        return [
            'id' => $comment->getId(),
            'content' => $comment->getContent(),
            'createdAt' => $comment->getCreatedAt()?->format('Y-m-d H:i:s'),
            'author' => [
                'id' => $comment->getAuthor()?->getId(),
                'name' => $comment->getAuthor()?->getName(),
                'email' => $comment->getAuthor()?->getEmail(),
            ],
            'post' => [
                'id' => $comment->getPost()?->getId(),
                'title' => $comment->getPost()?->getTitle(),
            ],
        ];
    }
}
