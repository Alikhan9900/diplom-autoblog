<?php

namespace App\Controller\Api;

use App\Entity\CarLot;
use App\Entity\User;
use App\Repository\CarLotRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/car-lots')]
class CarLotController extends AbstractController
{
    #[Route('', name: 'api_car_lot_index', methods: ['GET'])]
    public function index(CarLotRepository $carLotRepository): JsonResponse
    {
        $lots = $carLotRepository->findBy([], ['createdAt' => 'DESC']);

        return $this->json(array_map(
            fn (CarLot $lot) => $this->formatCarLot($lot),
            $lots
        ));
    }

    #[Route('/{id}', name: 'api_car_lot_show', methods: ['GET'])]
    public function show(?CarLot $carLot): JsonResponse
    {
        if (!$carLot) {
            return $this->json([
                'message' => 'Майданчик не знайдено.'
            ], 404);
        }

        return $this->json($this->formatCarLot($carLot));
    }

    #[Route('', name: 'api_car_lot_create', methods: ['POST'])]
    public function create(
        Request $request,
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

        $errors = $this->validateData($data);

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        $carLot = new CarLot();
        $this->fillFromData($carLot, $data);

        $entityManager->persist($carLot);
        $entityManager->flush();

        return $this->json([
            'message' => 'Автомобільний майданчик успішно створено.',
            'carLot' => $this->formatCarLot($carLot),
        ], 201);
    }

    #[Route('/{id}', name: 'api_car_lot_update', methods: ['PUT'])]
    public function update(
        ?CarLot $carLot,
        Request $request,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$carLot) {
            return $this->json([
                'message' => 'Майданчик не знайдено.'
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

        $errors = $this->validateData($data);

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        $this->fillFromData($carLot, $data);
        $carLot->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        return $this->json([
            'message' => 'Автомобільний майданчик успішно оновлено.',
            'carLot' => $this->formatCarLot($carLot),
        ]);
    }

    #[Route('/{id}', name: 'api_car_lot_delete', methods: ['DELETE'])]
    public function delete(
        ?CarLot $carLot,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$carLot) {
            return $this->json([
                'message' => 'Майданчик не знайдено.'
            ], 404);
        }

        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        if ($carLot->getCars()->count() > 0) {
            return $this->json([
                'message' => 'Неможливо видалити майданчик, до якого прив’язані автомобілі.'
            ], 422);
        }

        $entityManager->remove($carLot);
        $entityManager->flush();

        return $this->json([
            'message' => 'Автомобільний майданчик успішно видалено.'
        ]);
    }

    private function fillFromData(CarLot $carLot, array $data): void
    {
        $carLot->setName((string) $data['name']);
        $carLot->setCity((string) $data['city']);
        $carLot->setAddress((string) $data['address']);
        $carLot->setPhone($this->nullableString($data['phone'] ?? null));
        $carLot->setWorkingHours($this->nullableString($data['workingHours'] ?? null));
        $carLot->setDescription($this->nullableString($data['description'] ?? null));
    }

    private function validateData(array $data): array
    {
        $errors = [];

        $name = trim((string) ($data['name'] ?? ''));
        $city = trim((string) ($data['city'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));

        if ($name === '') {
            $errors['name'][] = 'Назва майданчика є обов’язковою.';
        }

        if ($city === '') {
            $errors['city'][] = 'Місто є обов’язковим.';
        }

        if ($address === '') {
            $errors['address'][] = 'Адреса є обов’язковою.';
        }

        return $errors;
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

    private function formatCarLot(CarLot $carLot): array
    {
        return [
            'id' => $carLot->getId(),
            'name' => $carLot->getName(),
            'city' => $carLot->getCity(),
            'address' => $carLot->getAddress(),
            'phone' => $carLot->getPhone(),
            'workingHours' => $carLot->getWorkingHours(),
            'description' => $carLot->getDescription(),
            'carsCount' => $carLot->getCars()->count(),
            'createdAt' => $carLot->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $carLot->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
