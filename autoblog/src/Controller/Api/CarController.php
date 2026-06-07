<?php

namespace App\Controller\Api;

use App\Entity\Car;
use App\Entity\User;
use App\Repository\CarRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\CarLotRepository;
use App\Entity\CarPriceHistory;
use App\Entity\CarStatusHistory;
use App\Repository\FavoriteCarRepository;
use App\Service\SavedCarSearchNotificationService;
use App\Repository\CarOrderRepository;

#[Route('/api/cars')]
class CarController extends AbstractController
{
    #[Route('', name: 'api_car_index', methods: ['GET'])]
    public function index(
        Request $request,
        CarRepository $carRepository,
        FavoriteCarRepository $favoriteCarRepository
    ): JsonResponse {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, min(30, (int) $request->query->get('limit', 9)));

        $result = $carRepository->findByFilters(
            $request->query->get('search'),
            $request->query->get('brand'),
            $request->query->get('model'),
            $request->query->get('status'),
            $request->query->get('fuelType'),
            $request->query->get('transmission'),
            $request->query->get('bodyType'),
            $request->query->get('yearFrom') !== null && $request->query->get('yearFrom') !== ''
                ? (int) $request->query->get('yearFrom')
                : null,
            $request->query->get('yearTo') !== null && $request->query->get('yearTo') !== ''
                ? (int) $request->query->get('yearTo')
                : null,
            $request->query->get('priceFrom') !== null && $request->query->get('priceFrom') !== ''
                ? (float) $request->query->get('priceFrom')
                : null,
            $request->query->get('priceTo') !== null && $request->query->get('priceTo') !== ''
                ? (float) $request->query->get('priceTo')
                : null,
            $request->query->get('carLotId') !== null && $request->query->get('carLotId') !== ''
                ? (int) $request->query->get('carLotId')
                : null,
            $request->query->get('driveType'),
            $request->query->get('color'),
            $request->query->get('mileageFrom') !== null && $request->query->get('mileageFrom') !== ''
                ? (int) $request->query->get('mileageFrom')
                : null,
            $request->query->get('mileageTo') !== null && $request->query->get('mileageTo') !== ''
                ? (int) $request->query->get('mileageTo')
                : null,
            $request->query->get('engineVolumeFrom') !== null && $request->query->get('engineVolumeFrom') !== ''
                ? (float) $request->query->get('engineVolumeFrom')
                : null,
            $request->query->get('engineVolumeTo') !== null && $request->query->get('engineVolumeTo') !== ''
                ? (float) $request->query->get('engineVolumeTo')
                : null,
            $request->query->get('powerHpFrom') !== null && $request->query->get('powerHpFrom') !== ''
                ? (int) $request->query->get('powerHpFrom')
                : null,
            $request->query->get('powerHpTo') !== null && $request->query->get('powerHpTo') !== ''
                ? (int) $request->query->get('powerHpTo')
                : null,
            $request->query->get('sort', 'newest'),
            $page,
            $limit
        );

        $items = [];

        foreach ($result['items'] as $car) {
            $items[] = $this->formatCar($car, $favoriteCarRepository);
        }

        return $this->json([
            'items' => $items,
            'pagination' => [
                'total' => $result['total'],
                'page' => $result['page'],
                'limit' => $result['limit'],
                'pages' => $result['pages'],
            ],
            'statuses' => $this->getStatusesForFrontend(),
        ]);
    }

    #[Route('/{id}/status', name: 'api_car_update_status', methods: ['PATCH'])]
    public function updateStatus(
        ?Car $car,
        Request $request,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$car) {
            return $this->json([
                'message' => 'Автомобіль не знайдено.'
            ], 404);
        }

        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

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

        $newStatus = (string) ($data['status'] ?? '');
        $comment = trim((string) ($data['comment'] ?? ''));

        if (!in_array($newStatus, Car::STATUSES, true)) {
            return $this->json([
                'errors' => [
                    'status' => ['Некоректний статус автомобіля.']
                ]
            ], 422);
        }

        $oldStatus = $car->getStatus();

        if ($oldStatus === $newStatus) {
            return $this->json([
                'message' => 'Статус автомобіля не змінено.',
                'car' => $this->formatCar($car),
            ]);
        }

        $car->setStatus($newStatus);
        $car->setUpdatedAt(new \DateTimeImmutable());

        $statusHistory = new CarStatusHistory();
        $statusHistory->setCar($car);
        $statusHistory->setOldStatus($oldStatus);
        $statusHistory->setNewStatus($newStatus);
        $statusHistory->setComment($comment !== '' ? $comment : 'Швидка зміна статусу з адмін-панелі.');
        $statusHistory->setChangedBy($user);
        $statusHistory->setChangedAt(new \DateTimeImmutable());

        $entityManager->persist($statusHistory);
        $entityManager->flush();

        return $this->json([
            'message' => 'Статус автомобіля успішно оновлено.',
            'car' => $this->formatCar($car),
        ]);
    }

    #[Route('/{id}', name: 'api_car_show', methods: ['GET'])]
    public function show(
        ?Car $car,
        FavoriteCarRepository $favoriteCarRepository,
        CarOrderRepository $orderRepository
    ): JsonResponse   {
        if (!$car) {
            return $this->json([
                'message' => 'Автомобіль не знайдено.'
            ], 404);
        }

        return $this->json($this->formatCar($car, $favoriteCarRepository, $orderRepository));
    }

    #[Route('', name: 'api_car_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        CarLotRepository $carLotRepository,
        SavedCarSearchNotificationService $savedCarSearchNotificationService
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

        $errors = $this->validateCarData($data);

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        $car = new Car();
        $this->fillCarFromData($car, $data, $carLotRepository);
        $car->setCreatedAt(new \DateTimeImmutable());

        $entityManager->persist($car);
        $entityManager->flush();

        $savedCarSearchNotificationService->notifyUsersAboutNewCar($car);

        return $this->json([
            'message' => 'Автомобіль успішно додано.',
            'car' => $this->formatCar($car),
        ], 201);
    }

    #[Route('/{id}', name: 'api_car_update', methods: ['PUT'])]
    public function update(
        ?Car $car,
        Request $request,
        EntityManagerInterface $entityManager,
        CarLotRepository $carLotRepository
    ): JsonResponse {
        if (!$car) {
            return $this->json([
                'message' => 'Автомобіль не знайдено.'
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

        $errors = $this->validateCarData($data);

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        $oldPrice = $car->getPrice();
        $oldStatus = $car->getStatus();
        $oldCurrency = $car->getCurrency();
        $user = $this->getUser();

        $this->fillCarFromData($car, $data, $carLotRepository);
        $car->setUpdatedAt(new \DateTimeImmutable());

        if ($oldPrice !== null && (float) $oldPrice !== (float) $car->getPrice()) {
            $priceHistory = new CarPriceHistory();
            $priceHistory->setCar($car);
            $priceHistory->setOldPrice((float) $oldPrice);
            $priceHistory->setNewPrice((float) $car->getPrice());
            $priceHistory->setCurrency($oldCurrency ?? $car->getCurrency() ?? 'USD');

            if ($user instanceof User) {
                $priceHistory->setChangedBy($user);
            }

            $entityManager->persist($priceHistory);
        }

        if ($oldStatus !== null && $oldStatus !== $car->getStatus()) {
            $statusHistory = new CarStatusHistory();
            $statusHistory->setCar($car);
            $statusHistory->setOldStatus($oldStatus);
            $statusHistory->setNewStatus((string) $car->getStatus());
            $statusHistory->setComment($data['statusComment'] ?? null);

            if ($user instanceof User) {
                $statusHistory->setChangedBy($user);
            }

            $entityManager->persist($statusHistory);
        }

        $entityManager->flush();

        return $this->json([
            'message' => 'Автомобіль успішно оновлено.',
            'car' => $this->formatCar($car),
        ]);
    }

    #[Route('/{id}/similar', name: 'api_car_similar', methods: ['GET'])]
    public function similar(
        ?Car $car,
        CarRepository $carRepository,
        FavoriteCarRepository $favoriteCarRepository
    ): JsonResponse {
        if (!$car) {
            return $this->json([
                'message' => 'Автомобіль не знайдено.'
            ], 404);
        }

        $similarCars = $carRepository->findSimilarCars($car, 3);

        return $this->json(array_map(
            fn (Car $similarCar) => $this->formatCar($similarCar, $favoriteCarRepository),
            $similarCars
        ));
    }

    #[Route('/{id}', name: 'api_car_delete', methods: ['DELETE'])]
    public function delete(
        ?Car $car,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$car) {
            return $this->json([
                'message' => 'Автомобіль не знайдено.'
            ], 404);
        }

        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $entityManager->remove($car);
        $entityManager->flush();

        return $this->json([
            'message' => 'Автомобіль успішно видалено.'
        ]);
    }

    private function fillCarFromData(Car $car, array $data, CarLotRepository $carLotRepository): void
    {
        $car->setBrand((string) $data['brand']);
        $car->setModel((string) $data['model']);
        $car->setYear((int) $data['year']);
        $car->setVin($this->nullableString($data['vin'] ?? null));
        $car->setMileage($this->nullableInt($data['mileage'] ?? null));
        $car->setFuelType($this->nullableString($data['fuelType'] ?? null));
        $car->setTransmission($this->nullableString($data['transmission'] ?? null));
        $car->setDriveType($this->nullableString($data['driveType'] ?? null));
        $car->setEngineVolume($this->nullableFloat($data['engineVolume'] ?? null));
        $car->setPowerHp($this->nullableInt($data['powerHp'] ?? null));
        $car->setBodyType($this->nullableString($data['bodyType'] ?? null));
        $car->setColor($this->nullableString($data['color'] ?? null));
        $car->setPrice((float) $data['price']);
        $car->setCurrency((string) ($data['currency'] ?? 'USD'));
        $car->setStatus((string) $data['status']);
        $car->setLocation($this->nullableString($data['location'] ?? null));
        $car->setDescription($this->nullableString($data['description'] ?? null));

        $arrivalDate = $data['arrivalDate'] ?? null;

        if ($arrivalDate) {
            $car->setArrivalDate(new \DateTimeImmutable((string) $arrivalDate));
        }
        $carLotId = $data['carLotId'] ?? null;

        if ($carLotId !== null && $carLotId !== '') {
            $carLot = $carLotRepository->find((int) $carLotId);
            $car->setCarLot($carLot);
        } else {
            $car->setCarLot(null);
        }
    }

    private function validateCarData(array $data): array
    {
        $errors = [];

        $brand = trim((string) ($data['brand'] ?? ''));
        $model = trim((string) ($data['model'] ?? ''));
        $year = (int) ($data['year'] ?? 0);
        $price = (float) ($data['price'] ?? 0);
        $status = (string) ($data['status'] ?? '');

        if ($brand === '') {
            $errors['brand'][] = 'Марка авто є обов’язковою.';
        }

        if ($model === '') {
            $errors['model'][] = 'Модель авто є обов’язковою.';
        }

        if ($year < 1950 || $year > ((int) date('Y') + 1)) {
            $errors['year'][] = 'Вкажіть коректний рік випуску.';
        }

        if ($price <= 0) {
            $errors['price'][] = 'Ціна повинна бути більшою за 0.';
        }

        if ($status === '') {
            $errors['status'][] = 'Статус авто є обов’язковим.';
        } elseif (!in_array($status, Car::STATUSES, true)) {
            $errors['status'][] = 'Некоректний статус авто.';
        }

        if (isset($data['mileage']) && $data['mileage'] !== '' && (int) $data['mileage'] < 0) {
            $errors['mileage'][] = 'Пробіг не може бути від’ємним.';
        }

        if (isset($data['powerHp']) && $data['powerHp'] !== '' && (int) $data['powerHp'] < 0) {
            $errors['powerHp'][] = 'Потужність не може бути від’ємною.';
        }

        if (isset($data['arrivalDate']) && $data['arrivalDate'] !== '') {
            try {
                new \DateTimeImmutable((string) $data['arrivalDate']);
            } catch (\Throwable) {
                $errors['arrivalDate'][] = 'Некоректна дата надходження.';
            }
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

    private function formatCar(
        Car $car,
        ?FavoriteCarRepository $favoriteCarRepository = null,
        ?CarOrderRepository $orderRepository = null
    ): array   {
        $isFavorite = false;
        $currentUser = $this->getUser();

        if ($currentUser instanceof User && $favoriteCarRepository !== null) {
            $isFavorite = $favoriteCarRepository->findUserFavorite($currentUser, $car) !== null;
        }
        $hasUserOrder = false;
        $userOrderId = null;

        if ($currentUser instanceof User && $orderRepository !== null) {
            $existingOrder = $orderRepository->findUserOrderForCar($currentUser, $car);

            if ($existingOrder) {
                $hasUserOrder = true;
                $userOrderId = $existingOrder->getId();
            }
        }
        $images = [];

        foreach ($car->getImages() as $image) {
            $images[] = [
                'id' => $image->getId(),
                'filename' => $image->getFilename(),
                'url' => '/uploads/cars/' . $image->getFilename(),
                'isMain' => $image->isMain(),
                'createdAt' => $image->getCreatedAt()?->format('Y-m-d H:i:s'),
            ];
        }

        $mainImage = $car->getMainImage();

        return [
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
            'statusLabel' => $this->getStatusLabel($car->getStatus()),
            'isFavorite' => $isFavorite,
            'hasUserOrder' => $hasUserOrder,
            'userOrderId' => $userOrderId,
            'canCreateOrder' => $car->getStatus() !== Car::STATUS_SOLD && !$hasUserOrder,
            'location' => $car->getLocation(),
            'carLot' => $car->getCarLot() ? [
                'id' => $car->getCarLot()->getId(),
                'name' => $car->getCarLot()->getName(),
                'city' => $car->getCarLot()->getCity(),
                'address' => $car->getCarLot()->getAddress(),
                'phone' => $car->getCarLot()->getPhone(),
                'workingHours' => $car->getCarLot()->getWorkingHours(),
            ] : null,
            'description' => $car->getDescription(),
            'images' => $images,
            'mainImageUrl' => $mainImage ? '/uploads/cars/' . $mainImage->getFilename() : null,
            'createdAt' => $car->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $car->getUpdatedAt()?->format('Y-m-d H:i:s'),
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

    private function getStatusLabel(?string $status): string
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

    private function getStatusesForFrontend(): array
    {
        return [
            ['value' => Car::STATUS_AVAILABLE, 'label' => 'В наявності'],
            ['value' => Car::STATUS_UNDER_ORDER, 'label' => 'Під замовлення'],
            ['value' => Car::STATUS_SOLD, 'label' => 'Продано'],
            ['value' => Car::STATUS_IN_TRANSIT, 'label' => 'В дорозі'],
            ['value' => Car::STATUS_RESERVED, 'label' => 'Заброньовано'],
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

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }


}
