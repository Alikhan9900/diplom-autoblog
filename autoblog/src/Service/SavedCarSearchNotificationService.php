<?php

namespace App\Service;

use App\Entity\Car;
use App\Entity\Notification;
use App\Entity\SavedCarSearch;
use App\Entity\User;
use App\Repository\SavedCarSearchRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class SavedCarSearchNotificationService
{
    public function __construct(
        private readonly SavedCarSearchRepository $savedCarSearchRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly NotificationService $notificationService,
        private readonly MailerInterface $mailer
    ) {
    }

    public function notifyUsersAboutNewCar(Car $car): void
    {
        $savedSearches = $this->savedCarSearchRepository->findWithEnabledEmailNotifications();

        foreach ($savedSearches as $savedSearch) {
            if (!$savedSearch instanceof SavedCarSearch) {
                continue;
            }

            if (!$this->carMatchesSearch($car, $savedSearch)) {
                continue;
            }

            $user = $savedSearch->getUser();

            if (!$user instanceof User) {
                continue;
            }

            $carTitle = $car->getBrand() . ' ' . $car->getModel() . ' ' . $car->getYear();

            $this->notificationService->create(
                $user,
                'Знайдено авто за вашим збереженим пошуком',
                'На майданчику з’явився автомобіль ' . $carTitle . ', який підходить під ваш пошук "' . $savedSearch->getName() . '".',
                Notification::TYPE_SYSTEM,
                null,
                $car->getId()
            );

            $this->sendEmail($user, $savedSearch, $car);

            $savedSearch->setLastNotifiedAt(new \DateTimeImmutable());
        }

        $this->entityManager->flush();
    }

    private function carMatchesSearch(Car $car, SavedCarSearch $search): bool
    {
        if ($search->getBrand() && mb_strtolower($car->getBrand()) !== mb_strtolower($search->getBrand())) {
            return false;
        }

        if ($search->getModel() && !str_contains(mb_strtolower($car->getModel()), mb_strtolower($search->getModel()))) {
            return false;
        }

        if ($search->getStatus() && $car->getStatus() !== $search->getStatus()) {
            return false;
        }

        if ($search->getFuelType() && mb_strtolower((string) $car->getFuelType()) !== mb_strtolower($search->getFuelType())) {
            return false;
        }

        if ($search->getTransmission() && mb_strtolower((string) $car->getTransmission()) !== mb_strtolower($search->getTransmission())) {
            return false;
        }

        if ($search->getDriveType() && mb_strtolower((string) $car->getDriveType()) !== mb_strtolower($search->getDriveType())) {
            return false;
        }

        if ($search->getBodyType() && mb_strtolower((string) $car->getBodyType()) !== mb_strtolower($search->getBodyType())) {
            return false;
        }

        if ($search->getColor() && !str_contains(mb_strtolower((string) $car->getColor()), mb_strtolower($search->getColor()))) {
            return false;
        }

        if ($search->getCarLot() && $car->getCarLot()?->getId() !== $search->getCarLot()->getId()) {
            return false;
        }

        if ($search->getYearFrom() !== null && $car->getYear() < $search->getYearFrom()) {
            return false;
        }

        if ($search->getYearTo() !== null && $car->getYear() > $search->getYearTo()) {
            return false;
        }

        if ($search->getPriceFrom() !== null && $car->getPrice() < $search->getPriceFrom()) {
            return false;
        }

        if ($search->getPriceTo() !== null && $car->getPrice() > $search->getPriceTo()) {
            return false;
        }

        if ($search->getMileageFrom() !== null && $car->getMileage() !== null && $car->getMileage() < $search->getMileageFrom()) {
            return false;
        }

        if ($search->getMileageTo() !== null && $car->getMileage() !== null && $car->getMileage() > $search->getMileageTo()) {
            return false;
        }

        if ($search->getEngineVolumeFrom() !== null && $car->getEngineVolume() !== null && $car->getEngineVolume() < $search->getEngineVolumeFrom()) {
            return false;
        }

        if ($search->getEngineVolumeTo() !== null && $car->getEngineVolume() !== null && $car->getEngineVolume() > $search->getEngineVolumeTo()) {
            return false;
        }

        if ($search->getPowerHpFrom() !== null && $car->getPowerHp() !== null && $car->getPowerHp() < $search->getPowerHpFrom()) {
            return false;
        }

        if ($search->getPowerHpTo() !== null && $car->getPowerHp() !== null && $car->getPowerHp() > $search->getPowerHpTo()) {
            return false;
        }

        return true;
    }

    private function sendEmail(User $user, SavedCarSearch $search, Car $car): void
    {
        $carTitle = $car->getBrand() . ' ' . $car->getModel() . ' ' . $car->getYear();

        $email = (new Email())
            ->from('no-reply@automaydanchyk.local')
            ->to($user->getEmail())
            ->subject('Нове авто за вашим збереженим пошуком')
            ->html(
                '<h2>Знайдено новий автомобіль</h2>' .
                '<p>За вашим збереженим пошуком <strong>' . htmlspecialchars($search->getName()) . '</strong> знайдено авто:</p>' .
                '<p><strong>' . htmlspecialchars($carTitle) . '</strong></p>' .
                '<p>Ціна: ' . number_format((float) $car->getPrice(), 0, '.', ' ') . ' ' . htmlspecialchars((string) $car->getCurrency()) . '</p>' .
                '<p>Статус: ' . htmlspecialchars((string) $car->getStatus()) . '</p>'
            );

        $this->mailer->send($email);
    }
}
