<?php
namespace App\Tests;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManager;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class RegistrationControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private UserRepository $userRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        // Ensure we have a clean database
        $container = static::getContainer();

        /** @var EntityManager $em */
        $em = $container->get('doctrine')->getManager();
        $this->userRepository = $container->get(UserRepository::class);

        foreach ($this->userRepository->findAll() as $user) {
            $em->remove($user);
        }

        $em->flush();
    }

    public function testLoginPageLinksToRegistration(): void
    {
        $crawler = $this->client->request('GET', '/');
        $this->client->click($crawler->selectLink('Zarejestruj się')->link());

        self::assertResponseIsSuccessful();
        self::assertPageTitleContains('Rejestracja');
    }

    public function testRegister(): void
    {
        $this->register('me@example.com', 'password123', 'password123', true);

        // FR-06: back to the login page with a message
        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Konto zostało założone');

        $user = $this->userRepository->findOneBy(['email' => 'me@example.com']);
        self::assertNotNull($user);
        // NFR-07: password stored hashed
        self::assertNotSame('password123', $user->getPassword());

        // The new account can log in
        $crawler = $this->client->request('GET', '/');
        $this->client->submit($crawler->selectButton('Zaloguj się')->form([
            '_username' => 'me@example.com',
            '_password' => 'password123',
        ]));
        self::assertResponseRedirects('/sheet');
    }

    public function testPasswordShorterThan8CharactersIsRejected(): void
    {
        $this->register('me@example.com', 'krotkie', 'krotkie', true);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'co najmniej 8 znaków');
        self::assertCount(0, $this->userRepository->findAll());
    }

    public function testPasswordsMustMatch(): void
    {
        $this->register('me@example.com', 'password123', 'password456', true);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Hasła muszą być takie same.');
        self::assertCount(0, $this->userRepository->findAll());
    }

    public function testPrivacyPolicyMustBeAccepted(): void
    {
        $this->register('me@example.com', 'password123', 'password123', false);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Musisz zaakceptować politykę prywatności.');
        self::assertCount(0, $this->userRepository->findAll());
    }

    public function testEmailMustBeUnique(): void
    {
        $this->register('me@example.com', 'password123', 'password123', true);
        self::assertResponseRedirects('/');

        $this->register('me@example.com', 'password456', 'password456', true);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Ten adres e-mail jest już zajęty.');
    }

    public function testLoggedInUserIsRedirectedAway(): void
    {
        $this->register('me@example.com', 'password123', 'password123', true);
        $this->client->loginUser($this->userRepository->findOneBy(['email' => 'me@example.com']));

        $this->client->request('GET', '/register');

        self::assertResponseRedirects('/sheet');
    }

    private function register(string $email, string $password, string $repeated, bool $acceptPrivacy): void
    {
        $crawler = $this->client->request('GET', '/register');
        $form = $crawler->selectButton('Zarejestruj się')->form([
            'registration_form[email]' => $email,
            'registration_form[plainPassword][first]' => $password,
            'registration_form[plainPassword][second]' => $repeated,
        ]);
        if ($acceptPrivacy) {
            $form['registration_form[agreeTerms]']->tick();
        }
        $this->client->submit($form);
    }
}
