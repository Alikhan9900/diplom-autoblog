<?php

namespace App\DataFixtures;

use App\Entity\Post;
use App\Entity\User;
use App\Entity\Category;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        // ===== USERS =====
        $admin = new User();
        $admin->setEmail('admin@autoblog.com');
        $admin->setName('Admin');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, '123456')
        );

        $manager->persist($admin);

        $user = new User();
        $user->setEmail('user@autoblog.com');
        $user->setName('User');
        $user->setRoles(['ROLE_USER']);
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, '123456')
        );

        $manager->persist($user);

        // ===== CATEGORIES =====
        $bmw = new Category();
        $bmw->setName('BMW');
        $manager->persist($bmw);

        $mercedes = new Category();
        $mercedes->setName('Mercedes-Benz');
        $manager->persist($mercedes);

        $audi = new Category();
        $audi->setName('Audi');
        $manager->persist($audi);

        // ===== POSTS =====
        $post1 = new Post();
        $post1->setTitle('Огляд BMW M5');
        $post1->setContent('Детальний огляд BMW M5: потужність, комфорт, керованість.');
        $post1->setImage('bmw-m5.jpg');
        $post1->setAuthor($admin);
        $post1->setCategory($bmw);

        $manager->persist($post1);

        $post2 = new Post();
        $post2->setTitle('Новий Mercedes-Benz GLE');
        $post2->setContent('Огляд Mercedes GLE: дизайн, салон, технології.');
        $post2->setImage('mercedes-gle.jpg');
        $post2->setAuthor($admin);
        $post2->setCategory($mercedes);

        $manager->persist($post2);

        $post3 = new Post();
        $post3->setTitle('Audi A6 — бізнес клас');
        $post3->setContent('Огляд Audi A6: комфорт, економічність, інновації.');
        $post3->setImage('audi-a6.jpg');
        $post3->setAuthor($user);
        $post3->setCategory($audi);

        $manager->persist($post3);

        $manager->flush();
    }
}
