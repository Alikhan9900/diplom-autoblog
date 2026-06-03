<?php

namespace App\Controller\Api;

use App\Entity\SavedCarSearch;
use App\Entity\User;
use App\Repository\CarLotRepository;
use App\Repository\SavedCarSearchRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/saved-car-searches')]
class SavedCarSearchController extends AbstractController
{
    #[Route('', name: 'api_saved_car_searches_index', methods: ['GET'])]
    public function index(SavedCarSearchRepository $repository): JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['message' => 'Користувач не авторизований.'], 401);
        }

        $items = $repository->findForUser($user);

        return $this->json(array_map(
            fn (SavedCarSearch $search) => $this->formatSearch($search),
            $items
        ));
    }

    #[Route('', name: 'api_saved_car_searches_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        CarLotRepository $carLotRepository
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['message' => 'Користувач не авторизований.'], 401);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(['message' => 'Невірний JSON формат.'], 400);
        }

        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            return $this->json([
                'errors' => [
                    'name' => ['Назва збереженого пошуку є обов’язковою.']
                ]
            ], 422);
        }

        $search = new SavedCarSearch();
        $search->setUser($user);

        $this->fillSearchFromData($search, $data, $carLotRepository);

        $entityManager->persist($search);
        $entityManager->flush();

        return $this->json([
            'message' => 'Пошук успішно збережено.',
            'search' => $this->formatSearch($search),
        ], 201);
    }

    #[Route('/{id}', name: 'api_saved_car_searches_update', methods: ['PUT'])]
    public function update(
        ?SavedCarSearch $search,
        Request $request,
        EntityManagerInterface $entityManager,
        CarLotRepository $carLotRepository
    ): JsonResponse {
        if (!$search) {
            return $this->json(['message' => 'Збережений пошук не знайдено.'], 404);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['message' => 'Користувач не авторизований.'], 401);
        }

        if ($search->getUser()?->getId() !== $user->getId()) {
            return $this->json(['message' => 'Немає доступу до цього пошуку.'], 403);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(['message' => 'Невірний JSON формат.'], 400);
        }

        $this->fillSearchFromData($search, $data, $carLotRepository);
        $search->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        return $this->json([
            'message' => 'Збережений пошук оновлено.',
            'search' => $this->formatSearch($search),
        ]);
    }

    #[Route('/{id}/toggle-email', name: 'api_saved_car_searches_toggle_email', methods: ['PATCH'])]
    public function toggleEmail(
        ?SavedCarSearch $search,
        Request $request,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$search) {
            return $this->json(['message' => 'Збережений пошук не знайдено.'], 404);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['message' => 'Користувач не авторизований.'], 401);
        }

        if ($search->getUser()?->getId() !== $user->getId()) {
            return $this->json(['message' => 'Немає доступу до цього пошуку.'], 403);
        }

        $data = json_decode($request->getContent(), true);

        $enabled = (bool) ($data['emailNotificationsEnabled'] ?? false);

        $search->setEmailNotificationsEnabled($enabled);
        $search->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        return $this->json([
            'message' => $enabled
                ? 'Email-сповіщення увімкнено.'
                : 'Email-сповіщення вимкнено.',
            'search' => $this->formatSearch($search),
        ]);
    }

    #[Route('/{id}', name: 'api_saved_car_searches_delete', methods: ['DELETE'])]
    public function delete(
        ?SavedCarSearch $search,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$search) {
            return $this->json(['message' => 'Збережений пошук не знайдено.'], 404);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['message' => 'Користувач не авторизований.'], 401);
        }

        if ($search->getUser()?->getId() !== $user->getId()) {
            return $this->json(['message' => 'Немає доступу до цього пошуку.'], 403);
        }

        $entityManager->remove($search);
        $entityManager->flush();

        return $this->json([
            'message' => 'Збережений пошук видалено.'
        ]);
    }

    private function fillSearchFromData(
        SavedCarSearch $search,
        array $data,
        CarLotRepository $carLotRepository
    ): void {
        $search->setName((string) $data['name']);
        $search->setBrand($data['brand'] ?? null);
        $search->setModel($data['model'] ?? null);
        $search->setStatus($data['status'] ?? null);
        $search->setFuelType($data['fuelType'] ?? null);
        $search->setTransmission($data['transmission'] ?? null);
        $search->setDriveType($data['driveType'] ?? null);
        $search->setBodyType($data['bodyType'] ?? null);
        $search->setColor($data['color'] ?? null);

        $search->setYearFrom($this->nullableInt($data['yearFrom'] ?? null));
        $search->setYearTo($this->nullableInt($data['yearTo'] ?? null));
        $search->setPriceFrom($this->nullableFloat($data['priceFrom'] ?? null));
        $search->setPriceTo($this->nullableFloat($data['priceTo'] ?? null));
        $search->setMileageFrom($this->nullableInt($data['mileageFrom'] ?? null));
        $search->setMileageTo($this->nullableInt($data['mileageTo'] ?? null));
        $search->setEngineVolumeFrom($this->nullableFloat($data['engineVolumeFrom'] ?? null));
        $search->setEngineVolumeTo($this->nullableFloat($data['engineVolumeTo'] ?? null));
        $search->setPowerHpFrom($this->nullableInt($data['powerHpFrom'] ?? null));
        $search->setPowerHpTo($this->nullableInt($data['powerHpTo'] ?? null));

        $search->setEmailNotificationsEnabled((bool) ($data['emailNotificationsEnabled'] ?? false));

        $carLotId = $data['carLotId'] ?? null;

        if ($carLotId !== null && $carLotId !== '') {
            $search->setCarLot($carLotRepository->find((int) $carLotId));
        } else {
            $search->setCarLot(null);
        }
    }

    private function formatSearch(SavedCarSearch $search): array
    {
        return [
            'id' => $search->getId(),
            'name' => $search->getName(),
            'brand' => $search->getBrand(),
            'model' => $search->getModel(),
            'status' => $search->getStatus(),
            'fuelType' => $search->getFuelType(),
            'transmission' => $search->getTransmission(),
            'driveType' => $search->getDriveType(),
            'bodyType' => $search->getBodyType(),
            'color' => $search->getColor(),
            'yearFrom' => $search->getYearFrom(),
            'yearTo' => $search->getYearTo(),
            'priceFrom' => $search->getPriceFrom(),
            'priceTo' => $search->getPriceTo(),
            'mileageFrom' => $search->getMileageFrom(),
            'mileageTo' => $search->getMileageTo(),
            'engineVolumeFrom' => $search->getEngineVolumeFrom(),
            'engineVolumeTo' => $search->getEngineVolumeTo(),
            'powerHpFrom' => $search->getPowerHpFrom(),
            'powerHpTo' => $search->getPowerHpTo(),
            'emailNotificationsEnabled' => $search->isEmailNotificationsEnabled(),
            'lastNotifiedAt' => $search->getLastNotifiedAt()?->format('Y-m-d H:i:s'),
            'carLot' => $search->getCarLot() ? [
                'id' => $search->getCarLot()->getId(),
                'name' => $search->getCarLot()->getName(),
                'city' => $search->getCarLot()->getCity(),
            ] : null,
            'createdAt' => $search->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $search->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    private function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    private function nullableFloat(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
