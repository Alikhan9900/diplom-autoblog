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

class RegisterController extends AbstractController
{
    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function register(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'message' => 'Невірний JSON формат.'
            ], 400);
        }

        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($password === '') {
            return $this->json([
                'errors' => [
                    'password' => ['Пароль є обов’язковим.']
                ]
            ], 422);
        }

        if (mb_strlen($password) < 6) {
            return $this->json([
                'errors' => [
                    'password' => ['Пароль повинен містити мінімум 6 символів.']
                ]
            ], 422);
        }

        $existingUser = $userRepository->findOneBy(['email' => mb_strtolower($email)]);

        if ($existingUser) {
            return $this->json([
                'errors' => [
                    'email' => ['Користувач з таким email вже існує.']
                ]
            ], 422);
        }

        $user = new User();
        $user->setName($name);
        $user->setEmail($email);
        $user->setRoles(['ROLE_USER']);

        $errors = $validator->validate($user);

        if (count($errors) > 0) {
            $formattedErrors = [];

            foreach ($errors as $error) {
                $field = $error->getPropertyPath();
                $formattedErrors[$field][] = $error->getMessage();
            }

            return $this->json([
                'errors' => $formattedErrors
            ], 422);
        }

        $hashedPassword = $passwordHasher->hashPassword($user, $password);
        $user->setPassword($hashedPassword);

        $entityManager->persist($user);
        $entityManager->flush();

        return $this->json([
            'message' => 'Користувач успішно зареєстрований.',
            'user' => [
                'id' => $user->getId(),
                'name' => $user->getName(),
                'email' => $user->getEmail(),
                'roles' => $user->getRoles(),
            ]
        ], 201);
    }
}
