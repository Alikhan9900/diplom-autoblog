<?php

namespace App\Controller\Api;

use App\Entity\Car;
use App\Entity\CarImage;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class CarImageController extends AbstractController
{
    #[Route('/api/cars/{id}/images', name: 'api_car_images_upload', methods: ['POST'])]
    #[Route('/api/cars/{id}/images', name: 'api_car_images_upload', methods: ['POST'])]
    public function upload(
        Car $car,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): JsonResponse {
        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $files = $request->files->all('images');

        if (empty($files)) {
            $singleFile = $request->files->get('image');

            if ($singleFile instanceof UploadedFile) {
                $files = [$singleFile];
            }
        }

        if (empty($files)) {
            return $this->json([
                'errors' => [
                    'images' => ['Оберіть хоча б одне фото.']
                ]
            ], 422);
        }

        $uploadedImages = [];

        /**
         * Важливо:
         * якщо в авто ще немає фото, тільки перше завантажене фото стане головним.
         * Інші фото з цієї ж пачки будуть звичайними.
         */
        $shouldSetFirstUploadedAsMain = $car->getImages()->count() === 0;
        $mainImageAlreadyAssigned = false;

        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }

            $fileErrors = $this->validateImageFile($file);

            if (!empty($fileErrors)) {
                return $this->json([
                    'errors' => [
                        'images' => $fileErrors
                    ]
                ], 422);
            }

            $filename = $this->uploadImage($file, $slugger);

            $image = new CarImage();
            $image->setFilename($filename);
            $image->setCar($car);

            if ($shouldSetFirstUploadedAsMain && !$mainImageAlreadyAssigned) {
                $image->setIsMain(true);
                $mainImageAlreadyAssigned = true;
            } else {
                $image->setIsMain(false);
            }

            $entityManager->persist($image);
            $uploadedImages[] = $image;
        }

        $entityManager->flush();

        $data = [];

        foreach ($uploadedImages as $image) {
            $data[] = $this->formatImage($image);
        }

        return $this->json([
            'message' => 'Фото успішно завантажено.',
            'images' => $data,
        ], 201);
    }

    #[Route('/api/cars/{carId}/images/{imageId}/main', name: 'api_car_image_set_main', methods: ['PATCH'])]
    public function setMain(
        int $carId,
        int $imageId,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $car = $entityManager->getRepository(Car::class)->find($carId);

        if (!$car) {
            return $this->json([
                'message' => 'Автомобіль не знайдено.'
            ], 404);
        }

        $selectedImage = $entityManager->getRepository(CarImage::class)->find($imageId);

        if (!$selectedImage || $selectedImage->getCar()?->getId() !== $car->getId()) {
            return $this->json([
                'message' => 'Фото не знайдено для цього автомобіля.'
            ], 404);
        }

        foreach ($car->getImages() as $image) {
            $image->setIsMain(false);
        }

        $selectedImage->setIsMain(true);

        $entityManager->flush();

        return $this->json([
            'message' => 'Головне фото оновлено.',
            'image' => $this->formatImage($selectedImage),
        ]);
    }

    #[Route('/api/cars/{carId}/images/{imageId}', name: 'api_car_image_delete', methods: ['DELETE'])]
    public function delete(
        int $carId,
        int $imageId,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $car = $entityManager->getRepository(Car::class)->find($carId);

        if (!$car) {
            return $this->json([
                'message' => 'Автомобіль не знайдено.'
            ], 404);
        }

        $image = $entityManager->getRepository(CarImage::class)->find($imageId);

        if (!$image || $image->getCar()?->getId() !== $car->getId()) {
            return $this->json([
                'message' => 'Фото не знайдено для цього автомобіля.'
            ], 404);
        }

        $wasMain = $image->isMain();
        $filename = $image->getFilename();

        $entityManager->remove($image);
        $entityManager->flush();

        $this->deleteImageFile($filename);

        if ($wasMain && $car->getImages()->count() > 0) {
            $firstImage = $car->getImages()->first();

            if ($firstImage instanceof CarImage) {
                $firstImage->setIsMain(true);
                $entityManager->flush();
            }
        }

        return $this->json([
            'message' => 'Фото успішно видалено.'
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

    private function validateImageFile(UploadedFile $file): array
    {
        $errors = [];

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
        ];

        if (!in_array($file->getMimeType(), $allowedMimeTypes, true)) {
            $errors[] = 'Дозволені тільки зображення JPG, PNG, WEBP або GIF.';
        }

        $maxSize = 5 * 1024 * 1024;

        if ($file->getSize() > $maxSize) {
            $errors[] = 'Розмір одного фото не повинен перевищувати 5 MB.';
        }

        return $errors;
    }

    private function uploadImage(UploadedFile $file, SluggerInterface $slugger): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $extension = $file->guessExtension() ?: 'bin';

        $newFilename = $safeFilename . '-' . uniqid() . '.' . $extension;

        $file->move(
            $this->getParameter('cars_upload_dir'),
            $newFilename
        );

        return $newFilename;
    }

    private function deleteImageFile(?string $filename): void
    {
        if (!$filename) {
            return;
        }

        $path = $this->getParameter('cars_upload_dir') . '/' . $filename;

        if (is_file($path)) {
            unlink($path);
        }
    }

    private function formatImage(CarImage $image): array
    {
        return [
            'id' => $image->getId(),
            'filename' => $image->getFilename(),
            'url' => '/uploads/cars/' . $image->getFilename(),
            'isMain' => $image->isMain(),
            'createdAt' => $image->getCreatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
