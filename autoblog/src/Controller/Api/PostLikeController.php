<?php

namespace App\Controller\Api;

use App\Entity\Post;
use App\Entity\PostLike;
use App\Entity\User;
use App\Repository\PostLikeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class PostLikeController extends AbstractController
{
    #[Route('/api/posts/{id}/like', name: 'api_post_like', methods: ['POST'])]
    public function like(
        Post $post,
        PostLikeRepository $postLikeRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $existingLike = $postLikeRepository->findUserLikeForPost($user, $post);

        if ($existingLike) {
            return $this->json([
                'message' => 'Ви вже лайкнули цей пост.'
            ], 409);
        }

        $like = new PostLike();
        $like->setUser($user);
        $like->setPost($post);

        $entityManager->persist($like);
        $entityManager->flush();

        return $this->json([
            'message' => 'Пост успішно лайкнуто.',
            'likesCount' => $postLikeRepository->countByPost($post),
            'likedByCurrentUser' => true,
        ], 201);
    }

    #[Route('/api/posts/{id}/like', name: 'api_post_unlike', methods: ['DELETE'])]
    public function unlike(
        Post $post,
        PostLikeRepository $postLikeRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $existingLike = $postLikeRepository->findUserLikeForPost($user, $post);

        if (!$existingLike) {
            return $this->json([
                'message' => 'Лайк для цього поста не знайдено.'
            ], 404);
        }

        $entityManager->remove($existingLike);
        $entityManager->flush();

        return $this->json([
            'message' => 'Лайк успішно прибрано.',
            'likesCount' => $postLikeRepository->countByPost($post),
            'likedByCurrentUser' => false,
        ]);
    }
}
