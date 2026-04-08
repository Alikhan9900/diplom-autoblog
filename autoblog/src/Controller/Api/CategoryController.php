<?php

namespace App\Controller\Api;

use App\Entity\Category;
use App\Entity\User;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/categories')]
class CategoryController extends AbstractController
{
    #[Route('', name: 'api_category_index', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository): JsonResponse
    {
        $categories = $categoryRepository->findBy([], ['id' => 'DESC']);

        $data = [];

        foreach ($categories as $category) {
            $data[] = $this->formatCategory($category);
        }

        return $this->json($data);
    }

    #[Route('/{id}', name: 'api_category_show', methods: ['GET'])]
    public function show(?Category $category): JsonResponse
    {
        if (!$category) {
            return $this->json([
                'message' => 'Категорію не знайдено.'
            ], 404);
        }

        return $this->json($this->formatCategory($category));
    }

    #[Route('', name: 'api_category_create', methods: ['POST'])]
    public function create(
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'message' => 'Невірний JSON формат.'
            ], 400);
        }

        $errors = $this->validateCategoryData($data, $categoryRepository);

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        $category = new Category();
        $category->setName(trim((string) $data['name']));

        $entityManager->persist($category);
        $entityManager->flush();

        return $this->json([
            'message' => 'Категорію успішно створено.',
            'category' => $this->formatCategory($category),
        ], 201);
    }

    #[Route('/{id}', name: 'api_category_update', methods: ['PUT'])]
    public function update(
        ?Category $category,
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$category) {
            return $this->json([
                'message' => 'Категорію не знайдено.'
            ], 404);
        }

        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'message' => 'Невірний JSON формат.'
            ], 400);
        }

        $errors = $this->validateCategoryData($data, $categoryRepository, $category);

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        $category->setName(trim((string) $data['name']));
        $entityManager->flush();

        return $this->json([
            'message' => 'Категорію успішно оновлено.',
            'category' => $this->formatCategory($category),
        ]);
    }

    #[Route('/{id}', name: 'api_category_delete', methods: ['DELETE'])]
    public function delete(
        ?Category $category,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$category) {
            return $this->json([
                'message' => 'Категорію не знайдено.'
            ], 404);
        }

        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        if ($category->getPosts()->count() > 0) {
            return $this->json([
                'message' => 'Неможливо видалити категорію, бо до неї прив’язані пости.'
            ], 409);
        }

        $entityManager->remove($category);
        $entityManager->flush();

        return $this->json([
            'message' => 'Категорію успішно видалено.'
        ]);
    }

    private function checkAdminAccess(): ?JsonResponse
    {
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

        return null;
    }

    private function validateCategoryData(
        array $data,
        CategoryRepository $categoryRepository,
        ?Category $currentCategory = null
    ): array {
        $errors = [];

        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            $errors['name'][] = 'Назва категорії є обов’язковою.';
            return $errors;
        }

        if (mb_strlen($name) < 2) {
            $errors['name'][] = 'Назва категорії повинна містити мінімум 2 символи.';
        }

        if (mb_strlen($name) > 255) {
            $errors['name'][] = 'Назва категорії не може бути довшою за 255 символів.';
        }

        $existingCategory = $categoryRepository->findOneBy(['name' => $name]);

        if ($existingCategory && $existingCategory->getId() !== $currentCategory?->getId()) {
            $errors['name'][] = 'Категорія з такою назвою вже існує.';
        }

        return $errors;
    }

    private function formatCategory(Category $category): array
    {
        return [
            'id' => $category->getId(),
            'name' => $category->getName(),
            'postsCount' => $category->getPosts()->count(),
        ];
    }
}
