<?php

namespace App\Tests\User\Entity;

use ApiPlatform\Core\Annotation\ApiProperty;
use App\User\Entity\User;
use Doctrine\Common\Annotations\AnnotationReader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * The user record never discloses what allows to sign in or to act in place of the user.
 *
 * @internal
 *
 * @coversNothing
 */
class UserSecretsTest extends TestCase
{
    /**
     * @dataProvider secrets
     */
    public function testSecretIsNeverReturned(string $property): void
    {
        $annotation = $this->annotation($property, ApiProperty::class);

        $this->assertNotNull($annotation);
        $this->assertFalse($annotation->readable);
    }

    /**
     * @dataProvider secrets
     */
    public function testTokenCannotBeSetWithTheProfile(string $property): void
    {
        $groups = $this->annotation($property, Groups::class);

        if ('password' === $property) {
            $this->assertContains('write', $groups->getGroups());

            return;
        }
        $this->assertSame([], array_intersect(['write', 'aWrite'], $groups ? $groups->getGroups() : []));
    }

    public function secrets(): array
    {
        return array_map(function (string $property) {
            return [$property];
        }, ['password', 'pwdToken', 'pwdTokenDate', 'emailToken', 'phoneToken', 'unsubscribeToken', 'parentalConsentToken']);
    }

    public function testProfileSavedWithoutPasswordKeepsIt(): void
    {
        $user = new User();
        $user->setPassword('hash');
        $user->setPassword(null);

        $this->assertSame('hash', $user->getPassword());
    }

    public function testPhoneValidationIsPendingWhileACodeIsExpected(): void
    {
        $user = new User();
        $this->assertFalse($user->isPhoneValidationPending());

        $user->setPhoneToken('1234');
        $this->assertTrue($user->isPhoneValidationPending());
    }

    private function annotation(string $property, string $class)
    {
        return (new AnnotationReader())->getPropertyAnnotation(new \ReflectionProperty(User::class, $property), $class);
    }
}
