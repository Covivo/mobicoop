<?php

/**
 * Copyright (c) 2019, MOBICOOP. All rights reserved.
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

namespace App\Geography\Repository;

use App\Auth\Entity\AuthItem;
use App\Geography\Entity\Address;
use App\Geography\Entity\Direction;
use App\Geography\Entity\Territory;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|Territory find($id, $lockMode = null, $lockVersion = null)
 * @method null|Territory findOneBy(array $criteria, array $orderBy = null)
 * @method Territory[]    findAll()
 * @method Territory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TerritoryRepository
{
    /**
     * @var EntityRepository
     */
    private $repository;

    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        $this->repository = $entityManager->getRepository(Territory::class);
    }

    public function find(int $id): ?Territory
    {
        return $this->repository->find($id);
    }

    public function findAll(): ?array
    {
        return $this->repository->findAll();
    }

    /**
     * Search a territory by its geoJson.
     */
    public function findByGeoJson(array $geoJson) {}

    /**
     * Find territories for a direction.
     *
     * @param Direction $direction The direction
     *
     * @return null|Territory[] The territories
     */
    public function findDirectionTerritories(Direction $direction)
    {
        $query = $this->repository->createQueryBuilder('t')
            ->join('\App\Geography\Entity\Direction', 'd')
            ->where('d.id = :id')
            ->setParameter('id', $direction->getId())
            ->andWhere('ST_INTERSECTS(t.geoJsonDetail,d.geoJsonDetail)=1')
        ;

        return $query->getQuery()->getResult();
    }

    /**
     * Find territories for an Address.
     *
     * @param Address $address The address
     *
     * @return null|Territory[] The territories
     */
    public function findAddressTerritories(Address $address)
    {
        $query = $this->repository->createQueryBuilder('t')
            ->join('\App\Geography\Entity\Address', 'a')
            ->where('a.id = :id')
            ->setParameter('id', $address->getId())
            ->andWhere('ST_INTERSECTS(t.geoJsonDetail,a.geoJson)=1')
        ;

        return $query->getQuery()->getResult();
    }

    /**
     * Find territories of a point defined by its latitude and longitude.
     *
     * @param float $latitude  Latitude of the point
     * @param float $longitude Longitude of the point
     *
     * @return null|array The territories
     */
    public function findPointTerritories(float $latitude, float $longitude)
    {
        $conn = $this->entityManager->getConnection();

        // we get only territories's ids
        $sql = "SELECT t.id FROM territory t
        WHERE ST_INTERSECTS(t.geo_json_detail,ST_GEOMFROMTEXT('POINT({$longitude} {$latitude})'))=1
        ";
        $stmt = $conn->prepare($sql);
        $stmtResult = $stmt->executeQuery();

        return $stmtResult->fetchAllAssociative();
    }

    /**
     * Find territories ids of a point defined by its latitude and longitude.
     *
     * @param float $latitude  Latitude of the point
     * @param float $longitude Longitude of the point
     *
     * @return null|array The territories ids
     */
    public function findPointTerritoriesIds(float $latitude, float $longitude)
    {
        $territories = $this->findPointTerritories($latitude, $longitude);

        $territoriesId = [];
        foreach ($territories as $territory) {
            $territoriesId[] = $territory['id'];
        }

        return $territoriesId;
    }

    public function findManagers(int $territoryId)
    {
        $conn = $this->entityManager->getConnection();

        $sql = 'SELECT u.given_name, u.family_name, u.email FROM user u INNER JOIN user_auth_assignment uaa ON u.id = uaa.user_id AND uaa.territory_id = '.$territoryId.' AND uaa.auth_item_id = '.AuthItem::ROLE_ADMIN;

        $stmt = $conn->prepare($sql);
        $stmtResult = $stmt->executeQuery();

        return $stmtResult->fetchAllAssociative();
    }

    /**
     * Find all territories that have at least one active gratuity campaign.
     *
     * @return Territory[] The territories with active campaigns
     */
    public function findTerritoriesWithActiveGratuityCampaigns(): array
    {
        $conn = $this->entityManager->getConnection();
        $today = (new \DateTime('now'))->format('Y-m-d H:i:s');

        $sql = "
            SELECT DISTINCT t.id
            FROM territory t
            INNER JOIN gratuity_campaign_territory gct ON gct.territory_id = t.id
            INNER JOIN gratuity_campaign gc ON gc.id = gct.gratuity_campaign_id
            WHERE gc.status = 1
            AND gc.start_date <= :today
            AND gc.end_date >= :today
        ";

        $stmt = $conn->prepare($sql);
        $stmtResult = $stmt->executeQuery(['today' => $today]);
        $results = $stmtResult->fetchAllAssociative();

        $territoryIds = array_column($results, 'id');

        if (empty($territoryIds)) {
            return [];
        }

        return $this->repository->findBy(['id' => $territoryIds]);
    }
}
