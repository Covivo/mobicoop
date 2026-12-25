<?php

namespace App\DataProvider\ApiPlatform;

use ApiPlatform\Core\DataProvider\CollectionDataProviderInterface;
use ApiPlatform\Core\DataProvider\RestrictedDataProviderInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @internal
 *
 * @coversNothing
 */
class CollectionDataProviderChainTest extends TestCase
{
    public function testReturnsTheListOfTheFirstSupportingProvider()
    {
        $request = new Request();

        $this->assertSame(['b'], $this->collection($request, [$this->provider(['a'], false), $this->provider(['b']), $this->provider(['c'])]));
        $this->assertFalse($request->attributes->has(CollectionDataProviderChain::RESULT_ATTRIBUTE));
    }

    /**
     * @dataProvider resultsOtherThanLists
     *
     * @param mixed $result
     */
    public function testKeepsAResultOtherThanAList($result)
    {
        $request = new Request();

        $this->assertSame([], $this->collection($request, [$this->provider($result), $this->provider(['c'])]));
        $this->assertTrue($request->attributes->has(CollectionDataProviderChain::RESULT_ATTRIBUTE));
        $this->assertSame($result, $request->attributes->get(CollectionDataProviderChain::RESULT_ATTRIBUTE));
    }

    public function resultsOtherThanLists(): array
    {
        return ['nothing' => [null], 'object' => [new \stdClass()], 'response' => [new JsonResponse([])]];
    }

    public function testReturnsAnEmptyListWithoutSupportingProvider()
    {
        $this->assertSame([], $this->collection(new Request(), [$this->provider(['a'], false)]));
    }

    private function collection(Request $request, array $providers): iterable
    {
        $requestStack = new RequestStack();
        $requestStack->push($request);

        return (new CollectionDataProviderChain($providers, $requestStack))->getCollection(\stdClass::class, 'get');
    }

    private function provider($result, bool $supports = true): CollectionDataProviderInterface
    {
        return new class($result, $supports) implements CollectionDataProviderInterface, RestrictedDataProviderInterface {
            private $result;
            private $supports;

            public function __construct($result, bool $supports)
            {
                $this->result = $result;
                $this->supports = $supports;
            }

            public function supports(string $resourceClass, string $operationName = null, array $context = []): bool
            {
                return $this->supports;
            }

            public function getCollection(string $resourceClass, string $operationName = null)
            {
                return $this->result;
            }
        };
    }
}
