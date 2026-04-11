<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ProfileController extends AbstractController
{
    #[Route('/api/me', name: 'api_profile_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        return $this->json($this->formatUser($user));
    }

    #[Route('/api/me', name: 'api_profile_update', methods: ['PUT'])]
    public function update(
        Request $request,
        UserRepository $userRepository,
        ValidatorInterface $validator,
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

        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));

        $errors = [];

        if ($name === '') {
            $errors['name'][] = 'Ім’я є обов’язковим.';
        } elseif (mb_strlen($name) < 2) {
            $errors['name'][] = 'Ім’я повинно містити мінімум 2 символи.';
        } elseif (mb_strlen($name) > 255) {
            $errors['name'][] = 'Ім’я не може бути довшим за 255 символів.';
        }

        if ($email === '') {
            $errors['email'][] = 'Email є обов’язковим.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'][] = 'Введіть коректний email.';
        }

        $existingUser = $userRepository->findOneBy(['email' => mb_strtolower($email)]);

        if ($existingUser && $existingUser->getId() !== $user->getId()) {
            $errors['email'][] = 'Користувач з таким email вже існує.';
        }

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        $user->setName($name);
        $user->setEmail($email);

        $validationErrors = $validator->validate($user);

        if (count($validationErrors) > 0) {
            $formattedErrors = [];

            foreach ($validationErrors as $error) {
                $field = $error->getPropertyPath();
                $formattedErrors[$field][] = $error->getMessage();
            }

            return $this->json([
                'errors' => $formattedErrors
            ], 422);
        }

        $entityManager->flush();

        return $this->json([
            'message' => 'Профіль успішно оновлено.',
            'user' => $this->formatUser($user),
        ]);
    }

    #[Route('/api/me/password', name: 'api_profile_change_password', methods: ['PUT'])]
    public function changePassword(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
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

        $currentPassword = (string) ($data['current_password'] ?? '');
        $newPassword = (string) ($data['new_password'] ?? '');
        $confirmPassword = (string) ($data['confirm_password'] ?? '');

        $errors = [];

        if ($currentPassword === '') {
            $errors['current_password'][] = 'Поточний пароль є обов’язковим.';
        }

        if ($newPassword === '') {
            $errors['new_password'][] = 'Новий пароль є обов’язковим.';
        } elseif (mb_strlen($newPassword) < 6) {
            $errors['new_password'][] = 'Новий пароль повинен містити мінімум 6 символів.';
        }

        if ($confirmPassword === '') {
            $errors['confirm_password'][] = 'Підтвердження пароля є обов’язковим.';
        }

        if ($newPassword !== '' && $confirmPassword !== '' && $newPassword !== $confirmPassword) {
            $errors['confirm_password'][] = 'Підтвердження пароля не збігається.';
        }

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
            return $this->json([
                'errors' => [
                    'current_password' => ['Поточний пароль невірний.']
                ]
            ], 422);
        }

        $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
        $user->setPassword($hashedPassword);

        $entityManager->flush();

        return $this->json([
            'message' => 'Пароль успішно змінено.'
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->getId(),
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
            'postsCount' => $user->getPosts()->count(),
            'commentsCount' => $user->getComments()->count(),
            'likesCount' => $user->getLikes()->count(),
        ];
    }
}
