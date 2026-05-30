<?php

namespace App\DataFixtures;

use App\Entity\Car;
use App\Entity\CarLot;
use App\Entity\CarOrder;
use App\Entity\CarOwnerHistory;
use App\Entity\CarPriceHistory;
use App\Entity\CarStatusHistory;
use App\Entity\DeliveryStageHistory;
use App\Entity\DeliveryTracking;
use App\Entity\FavoriteCar;
use App\Entity\Notification;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\Category;
use App\Entity\Post;
use App\Entity\Comment;
use App\Entity\PostLike;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = $this->createUser(
            $manager,
            'admin@example.com',
            'Адміністратор',
            ['ROLE_USER', 'ROLE_ADMIN'],
            'password'
        );

        $user1 = $this->createUser(
            $manager,
            'user1@example.com',
            'Олександр Клієнт',
            ['ROLE_USER'],
            'password'
        );

        $user2 = $this->createUser(
            $manager,
            'user2@example.com',
            'Марина Покупець',
            ['ROLE_USER'],
            'password'
        );
        $newsCategory = $this->createCategory($manager, 'Новини авторинку');
        $reviewsCategory = $this->createCategory($manager, 'Огляди автомобілів');
        $tipsCategory = $this->createCategory($manager, 'Поради покупцям');
        $serviceCategory = $this->createCategory($manager, 'Обслуговування авто');

        $post1 = $this->createPost(
            $manager,
            'Як обрати автомобіль для покупки у 2026 році',
            'Під час вибору автомобіля важливо оцінити не лише марку та модель, а й технічний стан, пробіг, історію обслуговування, комплектацію та юридичну чистоту. На автомобільному майданчику покупець може порівняти декілька варіантів, переглянути детальні характеристики, фото, статус авто та залишити заявку на покупку або консультацію.',
            $tipsCategory,
            $admin,
            '-10 days'
        );

        $post2 = $this->createPost(
            $manager,
            'Огляд BMW X5: комфортний SUV для міста і траси',
            'BMW X5 залишається одним із найпопулярніших преміальних кросоверів. Автомобіль поєднує потужний дизельний двигун, повний привід, комфортний салон та високий рівень безпеки. Для покупців важливо звертати увагу на стан пневмопідвіски, коробки передач, сервісну історію та реальний пробіг.',
            $reviewsCategory,
            $admin,
            '-8 days'
        );

        $post3 = $this->createPost(
            $manager,
            'Що означає статус авто “в дорозі”',
            'Статус “в дорозі” означає, що автомобіль уже викуплений або відправлений до майданчика, але ще не прибув у кінцеву точку. Для таких автомобілів важливо мати прозорий трекінг доставки: аукціон, викуп, відправка, митниця та доставка. Це дозволяє клієнту розуміти, на якому етапі перебуває його замовлення.',
            $newsCategory,
            $user1,
            '-6 days'
        );

        $post4 = $this->createPost(
            $manager,
            'Чому важливо перевіряти історію зміни ціни автомобіля',
            'Історія зміни ціни допомагає зрозуміти, як змінювалася вартість автомобіля на майданчику. Якщо авто довго не продається, адміністратор може знизити ціну. Для покупця така інформація корисна, тому що вона показує динаміку попиту та дозволяє краще оцінити вигідність пропозиції.',
            $tipsCategory,
            $admin,
            '-5 days'
        );

        $post5 = $this->createPost(
            $manager,
            'Поради з обслуговування дизельного авто',
            'Дизельні автомобілі потребують регулярного обслуговування паливної системи, турбіни, фільтрів та системи очищення вихлопу. Перед покупкою дизельного авто варто перевірити сервісну історію, стан форсунок, турбіни, сажового фільтра та якість попереднього обслуговування.',
            $serviceCategory,
            $user2,
            '-3 days'
        );

        $post6 = $this->createPost(
            $manager,
            'Порівняння кросоверів: BMW X5, Audi Q7 та Mercedes-Benz GLE',
            'Преміальні кросовери BMW X5, Audi Q7 та Mercedes-Benz GLE мають схожу цільову аудиторію, але відрізняються характером. BMW X5 більше орієнтований на динаміку, Audi Q7 — на комфорт і простір, а Mercedes-Benz GLE — на плавність ходу та технологічність. Саме тому функція порівняння авто на платформі є корисною для покупців.',
            $reviewsCategory,
            $admin,
            '-1 day'
        );

        $this->createComment($manager, $post1, $user1, 'Корисна стаття, якраз шукаю авто для покупки.');
        $this->createComment($manager, $post1, $user2, 'Було б добре ще додати чек-лист перевірки авто.');
        $this->createComment($manager, $post2, $user1, 'BMW X5 справді хороший варіант, але обслуговування недешеве.');
        $this->createComment($manager, $post3, $user2, 'Трекінг доставки дуже зручна функція для клієнтів.');
        $this->createComment($manager, $post6, $user1, 'Порівняння авто виглядає дуже корисно.');

        $this->createPostLike($manager, $post1, $user1);
        $this->createPostLike($manager, $post1, $user2);
        $this->createPostLike($manager, $post2, $user1);
        $this->createPostLike($manager, $post3, $user2);
        $this->createPostLike($manager, $post6, $user1);
        $this->createPostLike($manager, $post6, $user2);

        $kyivLot = $this->createCarLot(
            $manager,
            'Київський автомайданчик',
            'Київ',
            'вул. Перемоги, 15',
            '+380991112233',
            'Пн-Пт 09:00-18:00',
            'Основна філія для автомобілів у наявності та під замовлення.'
        );

        $zhytomyrLot = $this->createCarLot(
            $manager,
            'Житомирський автомайданчик',
            'Житомир',
            'вул. Київська, 104',
            '+380671234567',
            'Пн-Сб 10:00-17:00',
            'Майданчик для зберігання авто після доставки та передпродажної підготовки.'
        );

        $lvivLot = $this->createCarLot(
            $manager,
            'Львівський автомайданчик',
            'Львів',
            'вул. Городоцька, 220',
            '+380501112244',
            'Пн-Пт 09:30-18:30',
            'Філія для авто із Європи та автомобілів під замовлення.'
        );

        $cars = [];

        $cars[] = $this->createCar($manager, [
            'brand' => 'BMW',
            'model' => 'X5',
            'year' => 2021,
            'vin' => 'WBAAA111222333444',
            'mileage' => 45000,
            'fuelType' => 'diesel',
            'transmission' => 'automatic',
            'driveType' => 'awd',
            'engineVolume' => 3.0,
            'powerHp' => 286,
            'bodyType' => 'SUV',
            'color' => 'black',
            'price' => 52000,
            'currency' => 'USD',
            'arrivalDate' => '-34 days',
            'status' => Car::STATUS_AVAILABLE,
            'location' => 'Київ',
            'description' => 'BMW X5 у гарному стані, повний привід, дизельний двигун, багата комплектація.',
            'carLot' => $kyivLot,
        ]);

        $cars[] = $this->createCar($manager, [
            'brand' => 'Audi',
            'model' => 'Q7',
            'year' => 2020,
            'vin' => 'WAUZZZ11122233344',
            'mileage' => 61000,
            'fuelType' => 'diesel',
            'transmission' => 'automatic',
            'driveType' => 'awd',
            'engineVolume' => 3.0,
            'powerHp' => 272,
            'bodyType' => 'SUV',
            'color' => 'white',
            'price' => 47500,
            'currency' => 'USD',
            'arrivalDate' => '-21 days',
            'status' => Car::STATUS_RESERVED,
            'location' => 'Житомир',
            'description' => 'Audi Q7 із панорамним дахом, шкіряним салоном та повною сервісною історією.',
            'carLot' => $zhytomyrLot,
        ]);

        $cars[] = $this->createCar($manager, [
            'brand' => 'Mercedes-Benz',
            'model' => 'GLE',
            'year' => 2022,
            'vin' => 'WDCGLE11122233344',
            'mileage' => 28000,
            'fuelType' => 'diesel',
            'transmission' => 'automatic',
            'driveType' => 'awd',
            'engineVolume' => 2.9,
            'powerHp' => 330,
            'bodyType' => 'SUV',
            'color' => 'gray',
            'price' => 68500,
            'currency' => 'USD',
            'arrivalDate' => '-12 days',
            'status' => Car::STATUS_IN_TRANSIT,
            'location' => 'Львів',
            'description' => 'Mercedes-Benz GLE під замовлення, авто проходить етап доставки.',
            'carLot' => $lvivLot,
        ]);

        $cars[] = $this->createCar($manager, [
            'brand' => 'Toyota',
            'model' => 'Camry',
            'year' => 2019,
            'vin' => 'JTNB11HK123456789',
            'mileage' => 79000,
            'fuelType' => 'petrol',
            'transmission' => 'automatic',
            'driveType' => 'fwd',
            'engineVolume' => 2.5,
            'powerHp' => 181,
            'bodyType' => 'sedan',
            'color' => 'silver',
            'price' => 23800,
            'currency' => 'USD',
            'arrivalDate' => '-48 days',
            'status' => Car::STATUS_AVAILABLE,
            'location' => 'Київ',
            'description' => 'Toyota Camry у наявності, економний двигун, надійний седан для щоденного використання.',
            'carLot' => $kyivLot,
        ]);

        $cars[] = $this->createCar($manager, [
            'brand' => 'Volkswagen',
            'model' => 'Tiguan',
            'year' => 2021,
            'vin' => 'WVGZZZ5NZMW123456',
            'mileage' => 39000,
            'fuelType' => 'petrol',
            'transmission' => 'automatic',
            'driveType' => 'awd',
            'engineVolume' => 2.0,
            'powerHp' => 220,
            'bodyType' => 'SUV',
            'color' => 'blue',
            'price' => 34500,
            'currency' => 'USD',
            'arrivalDate' => '-17 days',
            'status' => Car::STATUS_AVAILABLE,
            'location' => 'Житомир',
            'description' => 'Volkswagen Tiguan з повним приводом, сучасною мультимедіа та хорошою комплектацією.',
            'carLot' => $zhytomyrLot,
        ]);

        $cars[] = $this->createCar($manager, [
            'brand' => 'Porsche',
            'model' => 'Cayenne',
            'year' => 2018,
            'vin' => 'WP1ZZZ9YZJDA12345',
            'mileage' => 87000,
            'fuelType' => 'petrol',
            'transmission' => 'automatic',
            'driveType' => 'awd',
            'engineVolume' => 3.0,
            'powerHp' => 340,
            'bodyType' => 'SUV',
            'color' => 'black',
            'price' => 57000,
            'currency' => 'USD',
            'arrivalDate' => '-73 days',
            'status' => Car::STATUS_SOLD,
            'location' => 'Київ',
            'description' => 'Porsche Cayenne продано. Автомобіль використовувався для демонстрації історії продажу.',
            'carLot' => $kyivLot,
        ]);

        $cars[] = $this->createCar($manager, [
            'brand' => 'Honda',
            'model' => 'CR-V',
            'year' => 2020,
            'vin' => '2HKRW123456789000',
            'mileage' => 52000,
            'fuelType' => 'petrol',
            'transmission' => 'automatic',
            'driveType' => 'awd',
            'engineVolume' => 1.5,
            'powerHp' => 190,
            'bodyType' => 'SUV',
            'color' => 'red',
            'price' => 29800,
            'currency' => 'USD',
            'arrivalDate' => '-9 days',
            'status' => Car::STATUS_UNDER_ORDER,
            'location' => 'Львів',
            'description' => 'Honda CR-V під замовлення, очікується проходження митниці.',
            'carLot' => $lvivLot,
        ]);

        $cars[] = $this->createCar($manager, [
            'brand' => 'Skoda',
            'model' => 'Octavia',
            'year' => 2021,
            'vin' => 'TMBJJ7NE5M0123456',
            'mileage' => 41000,
            'fuelType' => 'diesel',
            'transmission' => 'manual',
            'driveType' => 'fwd',
            'engineVolume' => 2.0,
            'powerHp' => 150,
            'bodyType' => 'liftback',
            'color' => 'white',
            'price' => 24200,
            'currency' => 'USD',
            'arrivalDate' => '-29 days',
            'status' => Car::STATUS_AVAILABLE,
            'location' => 'Житомир',
            'description' => 'Skoda Octavia — практичний автомобіль для сім’ї або бізнесу.',
            'carLot' => $zhytomyrLot,
        ]);

        $this->createPriceHistory($manager, $cars[0], 54500, 52000, 'USD', $admin);
        $this->createPriceHistory($manager, $cars[3], 24900, 23800, 'USD', $admin);
        $this->createPriceHistory($manager, $cars[5], 59000, 57000, 'USD', $admin);

        $this->createStatusHistory(
            $manager,
            $cars[1],
            Car::STATUS_AVAILABLE,
            Car::STATUS_RESERVED,
            'Автомобіль заброньовано після підтвердження заявки.',
            $admin
        );

        $this->createStatusHistory(
            $manager,
            $cars[2],
            Car::STATUS_UNDER_ORDER,
            Car::STATUS_IN_TRANSIT,
            'Автомобіль викуплено та передано в доставку.',
            $admin
        );

        $this->createStatusHistory(
            $manager,
            $cars[5],
            Car::STATUS_AVAILABLE,
            Car::STATUS_SOLD,
            'Автомобіль продано клієнту.',
            $admin
        );

        $this->createOwnerHistory(
            $manager,
            $cars[0],
            'ТОВ Авто Майданчик Київ',
            '+380991112233',
            '-34 days',
            null,
            'Авто прийнято на баланс Київського майданчика.',
            $admin
        );

        $this->createOwnerHistory(
            $manager,
            $cars[5],
            'ТОВ Авто Майданчик Київ',
            '+380991112233',
            '-73 days',
            '-5 days',
            'Авто перебувало на майданчику до продажу.',
            $admin
        );

        $order1 = $this->createOrder(
            $manager,
            $user1,
            $cars[1],
            CarOrder::STATUS_APPROVED,
            '+380671111111',
            'Цікавить можливість огляду авто у вихідні.',
            'Заявку підтверджено, авто заброньовано за клієнтом.'
        );

        $order2 = $this->createOrder(
            $manager,
            $user1,
            $cars[2],
            CarOrder::STATUS_PROCESSING,
            '+380672222222',
            'Хочу відстежувати доставку цього автомобіля.',
            'Менеджер супроводжує доставку авто.'
        );

        $order3 = $this->createOrder(
            $manager,
            $user2,
            $cars[6],
            CarOrder::STATUS_PROCESSING,
            '+380503333333',
            'Цікавить орієнтовний термін доставки.',
            'Авто знаходиться на етапі митного оформлення.'
        );

        $order4 = $this->createOrder(
            $manager,
            $user2,
            $cars[5],
            CarOrder::STATUS_COMPLETED,
            '+380504444444',
            'Готовий купити авто після огляду.',
            'Угоду завершено.'
        );

        $tracking1 = $this->createTracking(
            $manager,
            $order2,
            DeliveryTracking::STAGE_SHIPPING,
            '+18 days',
            'Автомобіль відправлено після викупу.'
        );

        $this->createDeliveryStage(
            $manager,
            $tracking1,
            DeliveryTracking::STAGE_AUCTION,
            DeliveryStageHistory::STATUS_COMPLETED,
            'Автомобіль успішно виграно на аукціоні.',
            $admin,
            '-9 days'
        );

        $this->createDeliveryStage(
            $manager,
            $tracking1,
            DeliveryTracking::STAGE_PURCHASE,
            DeliveryStageHistory::STATUS_COMPLETED,
            'Авто викуплено та підготовлено до відправки.',
            $admin,
            '-6 days'
        );

        $this->createDeliveryStage(
            $manager,
            $tracking1,
            DeliveryTracking::STAGE_SHIPPING,
            DeliveryStageHistory::STATUS_IN_PROGRESS,
            'Автомобіль знаходиться в дорозі.',
            $admin,
            '-2 days'
        );

        $tracking2 = $this->createTracking(
            $manager,
            $order3,
            DeliveryTracking::STAGE_CUSTOMS,
            '+10 days',
            'Автомобіль проходить митне оформлення.'
        );

        $this->createDeliveryStage(
            $manager,
            $tracking2,
            DeliveryTracking::STAGE_AUCTION,
            DeliveryStageHistory::STATUS_COMPLETED,
            'Авто виграно на аукціоні.',
            $admin,
            '-15 days'
        );

        $this->createDeliveryStage(
            $manager,
            $tracking2,
            DeliveryTracking::STAGE_PURCHASE,
            DeliveryStageHistory::STATUS_COMPLETED,
            'Авто викуплено.',
            $admin,
            '-12 days'
        );

        $this->createDeliveryStage(
            $manager,
            $tracking2,
            DeliveryTracking::STAGE_SHIPPING,
            DeliveryStageHistory::STATUS_COMPLETED,
            'Авто доставлено до митного складу.',
            $admin,
            '-5 days'
        );

        $this->createDeliveryStage(
            $manager,
            $tracking2,
            DeliveryTracking::STAGE_CUSTOMS,
            DeliveryStageHistory::STATUS_IN_PROGRESS,
            'Очікується завершення митного оформлення.',
            $admin,
            '-1 day'
        );

        $this->createFavorite($manager, $user1, $cars[0]);
        $this->createFavorite($manager, $user1, $cars[2]);
        $this->createFavorite($manager, $user2, $cars[3]);
        $this->createFavorite($manager, $user2, $cars[6]);

        $this->createNotification(
            $manager,
            $user1,
            'Оновлено статус заявки',
            'Статус вашої заявки на Audi Q7 змінено на: Підтверджено.',
            Notification::TYPE_ORDER,
            $order1->getId(),
            $cars[1]->getId()
        );

        $this->createNotification(
            $manager,
            $user1,
            'Оновлено трекінг доставки',
            'Поточний етап доставки Mercedes-Benz GLE: Відправка.',
            Notification::TYPE_DELIVERY,
            $order2->getId(),
            $cars[2]->getId()
        );

        $this->createNotification(
            $manager,
            $user2,
            'Нове оновлення доставки',
            'Додано оновлення етапу доставки Honda CR-V: Митниця.',
            Notification::TYPE_DELIVERY,
            $order3->getId(),
            $cars[6]->getId()
        );

        $this->createNotification(
            $manager,
            $user2,
            'Заявку завершено',
            'Ваша заявка на Porsche Cayenne завершена.',
            Notification::TYPE_ORDER,
            $order4->getId(),
            $cars[5]->getId(),
            true
        );

        $manager->flush();
    }

    private function createUser(
        ObjectManager $manager,
        string $email,
        string $name,
        array $roles,
        string $plainPassword
    ): User {
        $user = new User();

        $user->setEmail($email);

        if (method_exists($user, 'setName')) {
            $user->setName($name);
        }

        $user->setRoles($roles);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        $manager->persist($user);

        return $user;
    }

    private function createCarLot(
        ObjectManager $manager,
        string $name,
        string $city,
        string $address,
        ?string $phone,
        ?string $workingHours,
        ?string $description
    ): CarLot {
        $lot = new CarLot();
        $lot->setName($name);
        $lot->setCity($city);
        $lot->setAddress($address);
        $lot->setPhone($phone);
        $lot->setWorkingHours($workingHours);
        $lot->setDescription($description);

        $manager->persist($lot);

        return $lot;
    }

    private function createCar(ObjectManager $manager, array $data): Car
    {
        $car = new Car();

        $car->setBrand($data['brand']);
        $car->setModel($data['model']);
        $car->setYear($data['year']);
        $car->setVin($data['vin']);
        $car->setMileage($data['mileage']);
        $car->setFuelType($data['fuelType']);
        $car->setTransmission($data['transmission']);
        $car->setDriveType($data['driveType']);
        $car->setEngineVolume($data['engineVolume']);
        $car->setPowerHp($data['powerHp']);
        $car->setBodyType($data['bodyType']);
        $car->setColor($data['color']);
        $car->setPrice($data['price']);
        $car->setCurrency($data['currency']);
        $car->setArrivalDate(new \DateTimeImmutable($data['arrivalDate']));
        $car->setStatus($data['status']);
        $car->setLocation($data['location']);
        $car->setDescription($data['description']);
        $car->setCarLot($data['carLot']);

        if ($data['status'] === Car::STATUS_SOLD) {
            $car->setUpdatedAt(new \DateTimeImmutable('-5 days'));
        }

        $manager->persist($car);

        return $car;
    }

    private function createPriceHistory(
        ObjectManager $manager,
        Car $car,
        float $oldPrice,
        float $newPrice,
        string $currency,
        User $changedBy
    ): void {
        $history = new CarPriceHistory();
        $history->setCar($car);
        $history->setOldPrice($oldPrice);
        $history->setNewPrice($newPrice);
        $history->setCurrency($currency);
        $history->setChangedBy($changedBy);
        $history->setChangedAt(new \DateTimeImmutable('-7 days'));

        $manager->persist($history);
    }

    private function createStatusHistory(
        ObjectManager $manager,
        Car $car,
        string $oldStatus,
        string $newStatus,
        ?string $comment,
        User $changedBy
    ): void {
        $history = new CarStatusHistory();
        $history->setCar($car);
        $history->setOldStatus($oldStatus);
        $history->setNewStatus($newStatus);
        $history->setComment($comment);
        $history->setChangedBy($changedBy);
        $history->setChangedAt(new \DateTimeImmutable('-4 days'));

        $manager->persist($history);
    }

    private function createOwnerHistory(
        ObjectManager $manager,
        Car $car,
        string $ownerName,
        ?string $ownerPhone,
        string $startDate,
        ?string $endDate,
        ?string $comment,
        User $createdBy
    ): void {
        $history = new CarOwnerHistory();
        $history->setCar($car);
        $history->setOwnerName($ownerName);
        $history->setOwnerPhone($ownerPhone);
        $history->setStartDate(new \DateTimeImmutable($startDate));
        $history->setEndDate($endDate ? new \DateTimeImmutable($endDate) : null);
        $history->setComment($comment);
        $history->setCreatedBy($createdBy);

        $manager->persist($history);
    }

    private function createOrder(
        ObjectManager $manager,
        User $user,
        Car $car,
        string $status,
        string $phone,
        ?string $customerComment,
        ?string $adminComment
    ): CarOrder {
        $order = new CarOrder();
        $order->setUser($user);
        $order->setCar($car);
        $order->setStatus($status);
        $order->setCustomerPhone($phone);
        $order->setCustomerComment($customerComment);
        $order->setAdminComment($adminComment);
        $order->setUpdatedAt(new \DateTimeImmutable('-1 day'));

        $manager->persist($order);

        return $order;
    }

    private function createTracking(
        ObjectManager $manager,
        CarOrder $order,
        string $currentStage,
        string $estimatedDeliveryDate,
        ?string $note
    ): DeliveryTracking {
        $tracking = new DeliveryTracking();
        $tracking->setCarOrder($order);
        $tracking->setCurrentStage($currentStage);
        $tracking->setEstimatedDeliveryDate(new \DateTimeImmutable($estimatedDeliveryDate));
        $tracking->setNote($note);
        $tracking->setUpdatedAt(new \DateTimeImmutable('-1 day'));

        $manager->persist($tracking);

        return $tracking;
    }

    private function createDeliveryStage(
        ObjectManager $manager,
        DeliveryTracking $tracking,
        string $stage,
        string $status,
        ?string $description,
        User $createdBy,
        string $createdAt
    ): void {
        $history = new DeliveryStageHistory();
        $history->setTracking($tracking);
        $history->setStage($stage);
        $history->setStatus($status);
        $history->setDescription($description);
        $history->setCreatedBy($createdBy);
        $history->setCreatedAt(new \DateTimeImmutable($createdAt));

        if ($status === DeliveryStageHistory::STATUS_COMPLETED) {
            $history->setCompletedAt(new \DateTimeImmutable($createdAt));
        }

        $manager->persist($history);
    }

    private function createFavorite(
        ObjectManager $manager,
        User $user,
        Car $car
    ): void {
        $favorite = new FavoriteCar();
        $favorite->setUser($user);
        $favorite->setCar($car);

        $manager->persist($favorite);
    }

    private function createNotification(
        ObjectManager $manager,
        User $user,
        string $title,
        string $message,
        string $type,
        ?int $relatedOrderId,
        ?int $relatedCarId,
        bool $isRead = false
    ): void {
        $notification = new Notification();
        $notification->setUser($user);
        $notification->setTitle($title);
        $notification->setMessage($message);
        $notification->setType($type);
        $notification->setRelatedOrderId($relatedOrderId);
        $notification->setRelatedCarId($relatedCarId);

        if ($isRead) {
            $notification->markAsRead();
        }

        $manager->persist($notification);
    }
    private function createCategory(ObjectManager $manager, string $name): Category
    {
        $category = new Category();
        $category->setName($name);

        $manager->persist($category);

        return $category;
    }

    private function createPost(
        ObjectManager $manager,
        string $title,
        string $content,
        Category $category,
        User $author,
        string $createdAt
    ): Post {
        $post = new Post();

        $post->setTitle($title);
        $post->setContent($content);
        $post->setCategory($category);
        $post->setAuthor($author);

        if (method_exists($post, 'setCreatedAt')) {
            $post->setCreatedAt(new \DateTimeImmutable($createdAt));
        }

        if (method_exists($post, 'setUpdatedAt')) {
            $post->setUpdatedAt(null);
        }

        $manager->persist($post);

        return $post;
    }

    private function createComment(
        ObjectManager $manager,
        Post $post,
        User $author,
        string $content
    ): Comment {
        $comment = new Comment();

        $comment->setPost($post);
        $comment->setAuthor($author);
        $comment->setContent($content);

        if (method_exists($comment, 'setCreatedAt')) {
            $comment->setCreatedAt(new \DateTimeImmutable());
        }

        $manager->persist($comment);

        return $comment;
    }
    private function createPostLike(
        ObjectManager $manager,
        Post $post,
        User $user
    ): void {
        $like = new PostLike();
        $like->setPost($post);
        $like->setUser($user);

        $manager->persist($like);
    }
}
