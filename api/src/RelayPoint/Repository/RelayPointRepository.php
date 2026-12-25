<?php

/**
 * Copyright (c) 2022, MOBICOOP. All rights reserved.
 * This project is dual licensed under AGPL and proprietary licence.
 ***************************
 *    This program is free software: you can redistribute it and/or modify
 *    it under the terms of the GNU Affero General Public License as
 *    published by the Free Software Foundation, either version 3 of the
 *    License, or (at your option) any later version.
 *
 *    This program is distributed in the hope that it will be useful,
 *    but WITHOUT ANY WARRANTY; without even the implied warranty of
 *    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *    GNU Affero General Public License for more details.
 *
 *    You should have received a copy of the GNU Affero General Public License
 *    along with this program.  If not, see <gnu.org/licenses>.
 ***************************
 *    Licence MOBICOOP described in the file
 *    LICENSE
 */

namespace App\RelayPoint\Repository;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Extension\QueryResultCollectionExtensionInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGenerator;
use ApiPlatform\Core\DataProvider\PaginatorInterface;
use App\RelayPoint\Entity\RelayPoint;
use App\User\Entity\User;
use App\Utility\Service\RequestValueParser;
use Doctrine\Common\Persistence\ManagerRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|RelayPoint find($id, $lockMode = null, $lockVersion = null)
 * @method null|RelayPoint findOneBy(array $criteria, array $orderBy = null)
 * @method RelayPoint[]    findAll()
 */
class RelayPointRepository
{
    /**
     * @var EntityRepository
     */
    private $repository;

    private $entityManager;
    private $collectionExtensions;
    private $managerRegistry;

    public function __construct(EntityManagerInterface $entityManager, ManagerRegistry $managerRegistry, iterable $collectionExtensions)
    {
        $this->entityManager = $entityManager;
        $this->collectionExtensions = $collectionExtensions;
        $this->managerRegistry = $managerRegistry;
        $this->repository = $entityManager->getRepository(RelayPoint::class);
    }

    public function find(int $id): ?RelayPoint
    {
        return $this->repository->find($id);
    }

    public function findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null): ?array
    {
        return $this->repository->findBy($criteria, $orderBy, $limit, $offset);
    }

    /**
     * Return all relaypoint with the given name and status.
     *
     * @return null|array|\Doctrine\DBAL\Driver\Statement|mixed The relay points found
     */
    public function findByNameAndStatus(string $name, int $status)
    {
        $query = $this->repository->createQueryBuilder('rp')
            ->where('rp.status = :status')
            ->setParameter('status', $status)
        ;

        foreach (explode(' ', $name) as $index => $word) {
            $query->andWhere('rp.name like :word'.$index)
                ->setParameter('word'.$index, RequestValueParser::contains($word))
            ;
        }

        return $query->getQuery()->getResult();
    }

    public function findByParams(string $search, array $params)
    {
        $query = $this->repository->createQueryBuilder('rp');

        foreach ($params as $key => $value) {
            switch ($key) {
                case 'name':
                    if (true === $value) {
                        $searchString = "(MATCH(rp.name) AGAINST(:search) > 0)";
                        $query
                            ->orWhere($searchString)
                            ->setParameter('search', $search)
                        ;
                    }

                    break;

                case 'addressLocality':
                    if (true === $value) {
                        $searchLocality = "(MATCH(a.addressLocality) AGAINST(:search) > 0)";
                        $query
                            ->leftJoin('rp.address', 'a')
                            ->orwhere($searchLocality)
                            ->setParameter('search', $search)
                        ;
                    }

                    break;

                case 'status':
                    $query
                        ->andWhere('rp.status = :status')
                        ->setParameter('status', $value)
                    ;

                    break;
            }
        }

        return $query->getQuery()->getResult();
    }

    /**
     * Return all relay points in the given territory.
     *
     * @return null|array|\Doctrine\DBAL\Driver\Statement|mixed The relay points found
     */
    public function findAllInTerritory(Territory $territory)
    {
        $query = $this->entityManager->createQuery('
            SELECT rp from App\\RelayPoint\\Entity\\RelayPoint rp, a from App\\Geography\\Entity\\Address a, App\\Geography\\Entity\\Territory t
            where rp.address_id = a.id and t.id = '.$territory->getId().'
            and ST_CONTAINS(t.geoJsonDetail,a.geoJson)=1
        ');

        return $query->getResult();
    }

    /**
     * Find the public relaypoints and some private if the current user is entitled to (i.e community...).
     *
     * @param null|User $user          The User who make the request
     * @param array     $context       The operation context
     * @param string    $operationName The operation name
     *
     * @return null|array The relay points found
     */
    public function findRelayPoints(User $user = null, array $context = [], string $operationName): PaginatorInterface
    {
        $query = $this->repository->createQueryBuilder('rp');

        if (!is_null($user) && 'public' == $operationName) {
            // for public list, we filter to get only publi relay points, or the ones related to a community where the user is a member
            $query->where('(rp.private is null or rp.private = 0) and rp.status = '.RelayPoint::STATUS_ACTIVE)
                ->leftJoin('rp.community', 'c')
                ->leftJoin('c.communityUsers', 'cu')
                ->orWhere('cu.user = :user')
                ->setParameter('user', $user)
            ;
        } else {
            $query->where('rp.status = '.RelayPoint::STATUS_ACTIVE);
        }
        $queryNameGenerator = new QueryNameGenerator();

        foreach ($this->collectionExtensions as $extension) {
            $extension->applyToCollection($query, $queryNameGenerator, RelayPoint::class, $operationName, $context);
            if ($extension instanceof QueryResultCollectionExtensionInterface && $extension->supportsResult(RelayPoint::class, $operationName)) {
                return $extension->getResult($query, RelayPoint::class, $operationName);
            }
        }

        return $query->getQuery()->getResult();
    }

    public function getByLatLon(float $lat, float $lon)
    {
        $query = $this->repository->createQueryBuilder('rp');
        $query->join('rp.address', 'a')
            ->where('a.latitude = :lat')
            ->andWhere('a.longitude = :lon')
            ->setParameter('lat', $lat)
            ->setParameter('lon', $lon)
        ;

        return $query->getQuery()->getResult();
    }

    public function getByLatLonOrExternalId(float $lat, float $lon, string $externalId)
    {
        $query = $this->repository->createQueryBuilder('rp');
        $query->join('rp.address', 'a')
            ->where('(a.latitude = :lat and a.longitude = :lon) or rp.externalId = :externalId')
            ->setParameter('lat', $lat)
            ->setParameter('lon', $lon)
            ->setParameter('externalId', $externalId)
        ;

        return $query->getQuery()->getResult();
    }
}
