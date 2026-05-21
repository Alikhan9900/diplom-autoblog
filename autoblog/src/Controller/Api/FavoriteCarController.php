<?php

namespace App\Controller\Api;

use App\Entity\Car;
use App\Entity\FavoriteCar;
use App\Entity\User;
use App\Repository\FavoriteCarRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class FavoriteCarController extends AbstractController
{
    #[Route('/api/cars/{id}/favorite', name: 'api_car_favorite_add', methods: ['POST'])]
    public function add(
        ?Car $car,
        FavoriteCarRepository $favoriteCarRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$car) {
            return $this->json([
                'message' => 'Автомобіль не знайдено.'
            ], 404);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $existingFavorite = $favoriteCarRepository->findUserFavorite($user, $car);

        if ($existingFavorite) {
            return $this->json([
                'message' => 'Автомобіль вже є в обраному.',
                'isFavorite' => true,
            ]);
        }

        $favorite = new FavoriteCar();
        $favorite->setUser($user);
        $favorite->setCar($car);

        $entityManager->persist($favorite);
        $entityManager->flush();

        return $this->json([
            'message' => 'Автомобіль додано в обране.',
            'isFavorite' => true,
        ], 201);
    }

    #[Route('/api/cars/{id}/favorite', name: 'api_car_favorite_remove', methods: ['DELETE'])]
    public function remove(
        ?Car $car,
        FavoriteCarRepository $favoriteCarRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$car) {
            return $this->json([
                'message' => 'Автомобіль не знайдено.'
            ], 404);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $favorite = $favoriteCarRepository->findUserFavorite($user, $car);

        if (!$favorite) {
            return $this->json([
                'message' => 'Автомобіля немає в обраному.',
                'isFavorite' => false,
            ]);
        }

        $entityManager->remove($favorite);
        $entityManager->flush();

        return $this->json([
            'message' => 'Автомобіль прибрано з обраного.',
            'isFavorite' => false,
        ]);
    }

    #[Route('/api/my-favorites', name: 'api_my_favorite_cars', methods: ['GET'])]
    public function myFavorites(FavoriteCarRepository $favoriteCarRepository): JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $favorites = $favoriteCarRepository->findForUser($user);

        return $this->json(array_map(
            fn (FavoriteCar $favorite) => $this->formatFavorite($favorite),
            $favorites
        ));
    }

    private function formatFavorite(FavoriteCar $favorite): array
    {
        $car = $favorite->getCar();

        return [
            'id' => $favorite->getId(),
            'createdAt' => $favorite->getCreatedAt()?->format('Y-m-d H:i:s'),
            'car' => $car ? [
                'id' => $car->getId(),
                'brand' => $car->getBrand(),
                'model' => $car->getModel(),
                'year' => $car->getYear(),
                'vin' => $car->getVin(),
                'mileage' => $car->getMileage(),
                'fuelType' => $car->getFuelType(),
                'transmission' => $car->getTransmission(),
                'driveType' => $car->getDriveType(),
                'engineVolume' => $car->getEngineVolume(),
                'powerHp' => $car->getPowerHp(),
                'bodyType' => $car->getBodyType(),
                'color' => $car->getColor(),
                'price' => $car->getPrice(),
                'currency' => $car->getCurrency(),
                'arrivalDate' => $car->getArrivalDate()?->format('Y-m-d'),
                'daysOnLot' => $this->calculateDaysOnLot($car),
                'status' => $car->getStatus(),
                'statusLabel' => $this->getCarStatusLabel($car->getStatus()),
                'location' => $car->getLocation(),
                'description' => $car->getDescription(),
                'mainImageUrl' => $car->getMainImage()
                    ? '/uploads/cars/' . $car->getMainImage()->getFilename()
                    : null,
                'carLot' => $car->getCarLot() ? [
                    'id' => $car->getCarLot()->getId(),
                    'name' => $car->getCarLot()->getName(),
                    'city' => $car->getCarLot()->getCity(),
                    'address' => $car->getCarLot()->getAddress(),
                    'phone' => $car->getCarLot()->getPhone(),
                    'workingHours' => $car->getCarLot()->getWorkingHours(),
                ] : null,
            ] : null,
        ];
    }

    private function calculateDaysOnLot(Car $car): int
    {
        if (!$car->getArrivalDate()) {
            return 0;
        }

        $today = new \DateTimeImmutable('today');

        return (int) $car->getArrivalDate()->diff($today)->format('%a');
    }

    private function getCarStatusLabel(?string $status): string
    {
        return match ($status) {
            Car::STATUS_AVAILABLE => 'В наявності',
            Car::STATUS_UNDER_ORDER => 'Під замовлення',
            Car::STATUS_SOLD => 'Продано',
            Car::STATUS_IN_TRANSIT => 'В дорозі',
            Car::STATUS_RESERVED => 'Заброньовано',
            default => 'Невідомо',
        };
    }
}
