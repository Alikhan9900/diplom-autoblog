<?php

namespace App\Controller\Api;

use App\Entity\Car;
use App\Entity\CarOrder;
use App\Entity\User;
use App\Repository\CarOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\NotificationService;

class CarOrderController extends AbstractController
{
    #[Route('/api/cars/{id}/orders', name: 'api_car_order_create', methods: ['POST'])]
    #[Route('/api/cars/{id}/orders', name: 'api_car_order_create', methods: ['POST'])]
    #[Route('/api/cars/{id}/orders', name: 'api_car_order_create', methods: ['POST'])]
    public function create(
        Car $car,
        Request $request,
        EntityManagerInterface $entityManager,
        CarOrderRepository $orderRepository
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        if ($car->getStatus() === Car::STATUS_SOLD) {
            return $this->json([
                'message' => 'Цей автомобіль уже продано.'
            ], 422);
        }

        $existingOrder = $orderRepository->findUserOrderForCar($user, $car);

        if ($existingOrder) {
            return $this->json([
                'message' => 'Ви вже залишили заявку на цей автомобіль.',
                'orderId' => $existingOrder->getId(),
            ], 422);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'message' => 'Невірний JSON формат.'
            ], 400);
        }

        $customerPhone = trim((string) ($data['customerPhone'] ?? ''));
        $customerComment = trim((string) ($data['customerComment'] ?? ''));

        $errors = [];

        if ($customerPhone === '') {
            $errors['customerPhone'][] = 'Номер телефону є обов’язковим.';
        } elseif (!preg_match('/^\+380\d{9}$/', $customerPhone)) {
            $errors['customerPhone'][] = 'Номер телефону має бути у форматі +380XXXXXXXXX.';
        }

        if ($customerComment !== '' && mb_strlen($customerComment) < 10) {
            $errors['customerComment'][] = 'Коментар має містити мінімум 10 символів.';
        }

        if (mb_strlen($customerComment) > 1000) {
            $errors['customerComment'][] = 'Коментар не повинен перевищувати 1000 символів.';
        }

        if (!empty($errors)) {
            return $this->json([
                'errors' => $errors
            ], 422);
        }

        $order = new CarOrder();
        $order->setUser($user);
        $order->setCar($car);
        $order->setCustomerPhone($customerPhone);
        $order->setCustomerComment($this->nullableString($customerComment));

        $entityManager->persist($order);
        $entityManager->flush();

        return $this->json([
            'message' => 'Заявку на автомобіль успішно створено.',
            'order' => $this->formatOrder($order),
        ], 201);
    }

    #[Route('/api/my-orders', name: 'api_my_orders', methods: ['GET'])]
    public function myOrders(CarOrderRepository $orderRepository): JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $orders = $orderRepository->findForUser($user);

        return $this->json(array_map(
            fn (CarOrder $order) => $this->formatOrder($order),
            $orders
        ));
    }

    #[Route('/api/admin/orders', name: 'api_admin_orders', methods: ['GET'])]
    public function adminOrders(
        Request $request,
        CarOrderRepository $orderRepository
    ): JsonResponse {
        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $status = $request->query->get('status');
        $orders = $orderRepository->findAllForAdmin($status);

        return $this->json([
            'items' => array_map(
                fn (CarOrder $order) => $this->formatOrder($order),
                $orders
            ),
            'statuses' => $this->getStatusesForFrontend(),
        ]);
    }

    #[Route('/api/admin/orders/{id}/status', name: 'api_admin_order_update_status', methods: ['PATCH'])]
    public function updateStatus(
        ?CarOrder $order,
        Request $request,
        NotificationService $notificationService,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$order) {
            return $this->json([
                'message' => 'Заявку не знайдено.'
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

        $status = (string) ($data['status'] ?? '');

        if (!in_array($status, CarOrder::STATUSES, true)) {
            return $this->json([
                'errors' => [
                    'status' => ['Некоректний статус заявки.']
                ]
            ], 422);
        }

        $order->setStatus($status);
        $order->setAdminComment($this->nullableString($data['adminComment'] ?? null));
        $order->setUpdatedAt(new \DateTimeImmutable());

        if ($status === CarOrder::STATUS_APPROVED) {
            $order->getCar()?->setStatus(Car::STATUS_RESERVED);
        }

        if ($status === CarOrder::STATUS_COMPLETED) {
            $order->getCar()?->setStatus(Car::STATUS_SOLD);
        }

        if ($status === CarOrder::STATUS_CANCELLED) {
            if ($order->getCar()?->getStatus() === Car::STATUS_RESERVED) {
                $order->getCar()?->setStatus(Car::STATUS_AVAILABLE);
            }
        }
        $carTitle = $order->getCar()
            ? $order->getCar()->getBrand() . ' ' . $order->getCar()->getModel() . ' ' . $order->getCar()->getYear()
            : 'автомобіль';

        $notificationService->createForOrder(
            $order,
            'Оновлено статус заявки',
            'Статус вашої заявки на ' . $carTitle . ' змінено на: ' . $this->getStatusLabel($order->getStatus()) . '.',
            \App\Entity\Notification::TYPE_ORDER
        );

        $entityManager->flush();

        return $this->json([
            'message' => 'Статус заявки успішно оновлено.',
            'order' => $this->formatOrder($order),
        ]);
    }

    private function formatOrder(CarOrder $order): array
    {
        $car = $order->getCar();

        return [
            'id' => $order->getId(),
            'status' => $order->getStatus(),
            'statusLabel' => $this->getStatusLabel($order->getStatus()),
            'customerPhone' => $order->getCustomerPhone(),
            'customerComment' => $order->getCustomerComment(),
            'adminComment' => $order->getAdminComment(),
            'createdAt' => $order->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $order->getUpdatedAt()?->format('Y-m-d H:i:s'),
            'user' => $order->getUser() ? [
                'id' => $order->getUser()->getId(),
                'name' => $order->getUser()->getName(),
                'email' => $order->getUser()->getEmail(),
            ] : null,
            'car' => $car ? [
                'id' => $car->getId(),
                'brand' => $car->getBrand(),
                'model' => $car->getModel(),
                'year' => $car->getYear(),
                'price' => $car->getPrice(),
                'currency' => $car->getCurrency(),
                'status' => $car->getStatus(),
                'statusLabel' => $this->getCarStatusLabel($car->getStatus()),
                'mainImageUrl' => $car->getMainImage()
                    ? '/uploads/cars/' . $car->getMainImage()->getFilename()
                    : null,
            ] : null,
        ];
    }

    private function getStatusLabel(?string $status): string
    {
        return match ($status) {
            CarOrder::STATUS_NEW => 'Нова заявка',
            CarOrder::STATUS_PROCESSING => 'В обробці',
            CarOrder::STATUS_APPROVED => 'Підтверджено',
            CarOrder::STATUS_CANCELLED => 'Скасовано',
            CarOrder::STATUS_COMPLETED => 'Завершено',
            default => 'Невідомо',
        };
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

    private function getStatusesForFrontend(): array
    {
        return [
            ['value' => CarOrder::STATUS_NEW, 'label' => 'Нова заявка'],
            ['value' => CarOrder::STATUS_PROCESSING, 'label' => 'В обробці'],
            ['value' => CarOrder::STATUS_APPROVED, 'label' => 'Підтверджено'],
            ['value' => CarOrder::STATUS_CANCELLED, 'label' => 'Скасовано'],
            ['value' => CarOrder::STATUS_COMPLETED, 'label' => 'Завершено'],
        ];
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

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
