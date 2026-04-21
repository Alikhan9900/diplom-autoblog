<?php

namespace App\Controller\Api;

use App\Entity\Post;
use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Repository\PostLikeRepository;
use App\Repository\PostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/api/posts')]
class PostController extends AbstractController
{
    #[Route('', name: 'api_post_index', methods: ['GET'])]
    public function index(
        Request $request,
        PostRepository $postRepository,
        CategoryRepository $categoryRepository,
        PostLikeRepository $postLikeRepository
    ): JsonResponse {
        $categoryId = $request->query->get('category_id');
        $search = $request->query->get('search');
        $sort = $request->query->get('sort', 'newest');
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, min(20, (int) $request->query->get('limit', 6)));

        $category = null;

        if ($categoryId !== null && $categoryId !== '') {
            $category = $categoryRepository->find((int) $categoryId);

            if (!$category) {
                return $this->json([
                    'message' => 'Категорію не знайдено.'
                ], 404);
            }
        }

        $result = $postRepository->findByFilters(
            $search,
            $category,
            $sort,
            $page,
            $limit
        );

        $data = [];

        foreach ($result['items'] as $post) {
            $data[] = $this->formatPost($post, $postLikeRepository);
        }

        return $this->json([
            'items' => $data,
            'pagination' => [
                'total' => $result['total'],
                'page' => $result['page'],
                'limit' => $result['limit'],
                'pages' => $result['pages'],
            ]
        ]);
    }

    #[Route('/{id}', name: 'api_post_show', methods: ['GET'])]
    public function show(?Post $post, PostLikeRepository $postLikeRepository): JsonResponse
    {
        if (!$post) {
            return $this->json([
                'message' => 'Пост не знайдено.'
            ], 404);
        }

        return $this->json($this->formatPost($post, $postLikeRepository));
    }

    #[Route('', name: 'api_post_create', methods: ['POST'])]
    public function create(
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager,
        PostLikeRepository $postLikeRepository,
        SluggerInterface $slugger
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $data = [
            'title' => $request->request->get('title'),
            'content' => $request->request->get('content'),
            'category_id' => $request->request->get('category_id'),
        ];

        $validationErrors = $this->validatePostData($data);

        $uploadedFile = $request->files->get('image');
        $fileErrors = $this->validateImageFile($uploadedFile);

        if (!empty($fileErrors)) {
            $validationErrors['image'] = $fileErrors;
        }

        if (!empty($validationErrors)) {
            return $this->json([
                'errors' => $validationErrors
            ], 422);
        }

        $category = $categoryRepository->find((int) $data['category_id']);

        if (!$category) {
            return $this->json([
                'errors' => [
                    'category_id' => ['Категорію не знайдено.']
                ]
            ], 422);
        }

        $post = new Post();
        $post->setTitle((string) $data['title']);
        $post->setContent((string) $data['content']);
        $post->setAuthor($user);
        $post->setCategory($category);
        $post->setCreatedAt(new \DateTimeImmutable());

        if ($uploadedFile instanceof UploadedFile) {
            $fileName = $this->uploadImage($uploadedFile, $slugger);
            $post->setImage($fileName);
        }

        $entityManager->persist($post);
        $entityManager->flush();

        return $this->json([
            'message' => 'Пост успішно створено.',
            'post' => $this->formatPost($post, $postLikeRepository),
        ], 201);
    }

    #[Route('/{id}', name: 'api_post_update', methods: ['POST', 'PUT'])]
    public function update(
        ?Post $post,
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager,
        PostLikeRepository $postLikeRepository,
        SluggerInterface $slugger
    ): JsonResponse {
        if (!$post) {
            return $this->json([
                'message' => 'Пост не знайдено.'
            ], 404);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        if (!$this->canManagePost($user, $post)) {
            return $this->json([
                'message' => 'У вас немає прав для редагування цього поста.'
            ], 403);
        }

        $data = [
            'title' => $request->request->get('title'),
            'content' => $request->request->get('content'),
            'category_id' => $request->request->get('category_id'),
        ];

        $validationErrors = $this->validatePostData($data);

        $uploadedFile = $request->files->get('image');
        $fileErrors = $this->validateImageFile($uploadedFile);

        if (!empty($fileErrors)) {
            $validationErrors['image'] = $fileErrors;
        }

        if (!empty($validationErrors)) {
            return $this->json([
                'errors' => $validationErrors
            ], 422);
        }

        $category = $categoryRepository->find((int) $data['category_id']);

        if (!$category) {
            return $this->json([
                'errors' => [
                    'category_id' => ['Категорію не знайдено.']
                ]
            ], 422);
        }

        $post->setTitle((string) $data['title']);
        $post->setContent((string) $data['content']);
        $post->setCategory($category);
        $post->setUpdatedAt(new \DateTimeImmutable());

        if ($uploadedFile instanceof UploadedFile) {
            $fileName = $this->uploadImage($uploadedFile, $slugger);
            $post->setImage($fileName);
        }

        $entityManager->flush();

        return $this->json([
            'message' => 'Пост успішно оновлено.',
            'post' => $this->formatPost($post, $postLikeRepository),
        ]);
    }

    #[Route('/{id}', name: 'api_post_delete', methods: ['DELETE'])]
    public function delete(
        ?Post $post,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$post) {
            return $this->json([
                'message' => 'Пост не знайдено.'
            ], 404);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        if (!$this->canManagePost($user, $post)) {
            return $this->json([
                'message' => 'У вас немає прав для видалення цього поста.'
            ], 403);
        }

        $entityManager->remove($post);
        $entityManager->flush();

        return $this->json([
            'message' => 'Пост успішно видалено.'
        ]);
    }

    private function validatePostData(array $data): array
    {
        $errors = [];

        $title = trim((string) ($data['title'] ?? ''));
        $content = trim((string) ($data['content'] ?? ''));

        if ($title === '') {
            $errors['title'][] = 'Заголовок є обов’язковим.';
        } elseif (mb_strlen($title) < 3) {
            $errors['title'][] = 'Заголовок повинен містити мінімум 3 символи.';
        } elseif (mb_strlen($title) > 255) {
            $errors['title'][] = 'Заголовок не може бути довшим за 255 символів.';
        }

        if ($content === '') {
            $errors['content'][] = 'Текст поста є обов’язковим.';
        } elseif (mb_strlen($content) < 10) {
            $errors['content'][] = 'Текст поста повинен містити мінімум 10 символів.';
        }

        if (!array_key_exists('category_id', $data) || (string) $data['category_id'] === '') {
            $errors['category_id'][] = 'Категорія є обов’язковою.';
        }

        return $errors;
    }

    private function validateImageFile(mixed $file): array
    {
        $errors = [];

        if ($file === null) {
            return $errors;
        }

        if (!$file instanceof UploadedFile) {
            $errors[] = 'Невірний формат файлу.';
            return $errors;
        }

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
        ];

        if (!in_array($file->getMimeType(), $allowedMimeTypes, true)) {
            $errors[] = 'Дозволені тільки зображення JPG, PNG, WEBP або GIF.';
        }

        $maxSize = 5 * 1024 * 1024; // 5 MB

        if ($file->getSize() > $maxSize) {
            $errors[] = 'Розмір зображення не повинен перевищувати 5 MB.';
        }

        return $errors;
    }

    private function canManagePost(User $user, Post $post): bool
    {
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        return $post->getAuthor()?->getId() === $user->getId();
    }

    private function uploadImage(UploadedFile $file, SluggerInterface $slugger): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $extension = $file->guessExtension() ?: 'bin';
        $newFilename = $safeFilename . '-' . uniqid() . '.' . $extension;

        $file->move(
            $this->getParameter('posts_upload_dir'),
            $newFilename
        );

        return $newFilename;
    }

    private function formatPost(Post $post, PostLikeRepository $postLikeRepository): array
    {
        $currentUser = $this->getUser();
        $likedByCurrentUser = false;

        if ($currentUser instanceof User) {
            $likedByCurrentUser = $postLikeRepository->findUserLikeForPost($currentUser, $post) !== null;
        }

        return [
            'id' => $post->getId(),
            'title' => $post->getTitle(),
            'content' => $post->getContent(),
            'image' => $post->getImage(),
            'imageUrl' => $post->getImage() ? '/uploads/posts/' . $post->getImage() : null,
            'createdAt' => $post->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $post->getUpdatedAt()?->format('Y-m-d H:i:s'),
            'author' => [
                'id' => $post->getAuthor()?->getId(),
                'name' => $post->getAuthor()?->getName(),
                'email' => $post->getAuthor()?->getEmail(),
            ],
            'category' => [
                'id' => $post->getCategory()?->getId(),
                'name' => $post->getCategory()?->getName(),
            ],
            'likesCount' => $postLikeRepository->countByPost($post),
            'likedByCurrentUser' => $likedByCurrentUser,
        ];
    }
}
