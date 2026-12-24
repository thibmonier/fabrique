<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\Decision;
use App\Acces\Http\AccessRefusedException;
use App\Web\Http\ImportAccessListener;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * US-003 x US-008: the import screen and API (`/import`, `/api/imports`) obey the rights matrix.
 * The listener is exercised directly with a real session-less token, so the test does not depend
 * on the import routes (owned by the Integration module) being present.
 */
final class ImportAccessTest extends AccesWebTestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function importRequests(): iterable
    {
        yield 'screen form' => ['POST', '/import'];
        yield 'screen page' => ['GET', '/import'];
        yield 'API upload' => ['POST', '/api/imports'];
        yield 'API result' => ['GET', '/api/imports/IMP-0042'];
    }

    #[DataProvider('importRequests')]
    public function testAnonymousIsRefused(string $method, string $path): void
    {
        self::assertSame(Decision::Unauthenticated, $this->decisionFor(null, $method, $path));
    }

    #[DataProvider('importRequests')]
    public function testProjectManagerIsRefused(string $method, string $path): void
    {
        self::assertSame(Decision::Forbidden, $this->decisionFor(self::MANAGER_C01, $method, $path));
    }

    #[DataProvider('importRequests')]
    public function testDirectorIsAllowed(string $method, string $path): void
    {
        // A browser form POST always carries the site's own Origin.
        self::assertNull($this->decisionFor(self::DIRECTOR, $method, $path, ['HTTP_ORIGIN' => 'http://localhost']));
    }

    public function testCrossOriginFormPostIsRefusedEvenForTheDirector(): void
    {
        self::assertSame(Decision::Forbidden, $this->decisionFor(self::DIRECTOR, 'POST', '/import', ['HTTP_ORIGIN' => 'https://evil.example']));
        self::assertNull($this->decisionFor(self::DIRECTOR, 'POST', '/import', ['HTTP_ORIGIN' => 'http://localhost']));
    }

    public function testScreenPostWithoutOriginIsRefusedButAnApiClientWithoutOneIsNot(): void
    {
        self::assertSame(Decision::Forbidden, $this->decisionFor(self::DIRECTOR, 'POST', '/import'));
        self::assertNull($this->decisionFor(self::DIRECTOR, 'POST', '/api/imports'));
    }

    public function testOtherPathsAreLeftAlone(): void
    {
        self::assertNull($this->decisionFor(null, 'GET', '/sante'));
    }

    /**
     * @param array<string, string> $server
     *
     * @return ?Decision null when the request is let through
     */
    private function decisionFor(?string $email, string $method, string $path, array $server = []): ?Decision
    {
        $tokenStorage = self::getContainer()->get('security.token_storage');
        $tokenStorage->setToken(null === $email ? null : $this->tokenFor($email));
        $request = Request::create('http://localhost' . $path, $method, [], [], [], $server);
        $listener = self::getContainer()->get(ImportAccessListener::class);

        try {
            $listener(new RequestEvent(static::$kernel ?? self::bootKernel(), $request, HttpKernelInterface::MAIN_REQUEST));
        } catch (AccessRefusedException $refused) {
            return $refused->decision;
        }

        return null;
    }

    private function tokenFor(string $email): \Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken
    {
        $user = self::getContainer()->get('doctrine')->getRepository(\App\Acces\Entity\Utilisateur::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(\App\Acces\Entity\Utilisateur::class, $user);

        return new \Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken($user, 'main', $user->getRoles());
    }
}
