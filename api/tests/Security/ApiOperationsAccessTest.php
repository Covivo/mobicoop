<?php

/**
 * Copyright (c) 2026, MOBICOOP. All rights reserved.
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

namespace App\Security;

use ApiPlatform\Core\Annotation\ApiResource;
use ApiPlatform\Core\Annotation\ApiSubresource;
use Doctrine\Common\Annotations\AnnotationReader;
use PHPUnit\Framework\TestCase;

/**
 * The website and the mobile application publish their API credentials: an operation without access control is
 * open to everybody. Each one must be listed here on purpose.
 *
 * @internal
 *
 * @coversNothing
 */
class ApiOperationsAccessTest extends TestCase
{
    private const OPEN_OPERATIONS = [
        'App\Article\Ressource\Article collection get',
        'App\Article\Ressource\Article item get',
        'App\CarpoolStandard\Entity\Booking collection carpool_standard_post',
        'App\CarpoolStandard\Entity\Booking collection carpool_standard_post_from_external',
        'App\CarpoolStandard\Entity\Booking item carpool_standard_get',
        'App\CarpoolStandard\Entity\Booking item carpool_standard_patch',
        'App\CarpoolStandard\Entity\Message collection carpool_standard_get',
        'App\CarpoolStandard\Entity\Message collection carpool_standard_post',
        'App\Carpool\Ressource\ClassicProof collection get',
        'App\Carpool\Ressource\DynamicAsk collection get',
        'App\Carpool\Ressource\DynamicProof collection get',
        'App\Communication\Entity\Contact collection get',
        'App\Communication\Entity\Contact item get',
        'App\Communication\Entity\Medium collection get',
        'App\Communication\Entity\Medium item get',
        'App\Communication\Ressource\ContactType collection get',
        'App\Communication\Ressource\ContactType item get',
        'App\Communication\Ressource\Report item get',
        'App\Community\Entity\Community collection manage',
        'App\Community\Entity\Community item members',
        'App\Community\Entity\Community item public',
        'App\Community\Entity\CommunitySecurity collection ADMIN_post_securities',
        'App\DataProvider\Ressource\MangoPayHook collection mangoPayKYC',
        'App\DataProvider\Ressource\MangoPayHook collection mangoPayins',
        'App\DataProvider\Ressource\StripeHook collection stripeHook',
        'App\ExternalJourney\Entity\ExternalJourneyProvider collection ADMIN_get',
        'App\ExternalJourney\Entity\ExternalJourneyProvider collection get',
        'App\ExternalJourney\Entity\ExternalJourneyProvider item get',
        'App\Gamification\Entity\Reward item tagAsNotified',
        'App\Gamification\Entity\RewardStep item tagAsNotified',
        'App\Geography\Entity\Address collection ADMIN_search',
        'App\Geography\Entity\Address collection reverse',
        'App\Geography\Entity\Address collection search',
        'App\Geography\Entity\Direction collection search',
        'App\Geography\Entity\Territory collection gratuityActive',
        'App\Geography\Ressource\Point collection get',
        'App\I18n\Entity\Language collection get',
        'App\I18n\Entity\Language item get',
        'App\I18n\Entity\Translate collection get',
        'App\I18n\Entity\Translate item get',
        'App\Import\Entity\Redirect collection get',
        'App\Import\Entity\Redirect item get',
        'App\Incentive\Resource\CeeSubscriptions collection get',
        'App\Incentive\Resource\EecEligibility collection get',
        'App\Incentive\Resource\EecInstance collection get',
        'App\Incentive\Resource\EecProvider collection get',
        'App\Incentive\Resource\Incentive collection get',
        'App\Journey\Entity\Journey collection carpools',
        'App\Journey\Entity\Journey collection cities',
        'App\Journey\Entity\Journey collection destination',
        'App\Journey\Entity\Journey collection destinations',
        'App\Journey\Entity\Journey collection get',
        'App\Journey\Entity\Journey collection origin',
        'App\Journey\Entity\Journey collection originDestination',
        'App\Journey\Entity\Journey collection origins',
        'App\Journey\Entity\Journey collection popular',
        'App\Journey\Entity\Journey collection popularHome',
        'App\Journey\Entity\Journey item get',
        'App\MassCommunication\Ressource\MassCommunicationHook collection unsubscribeHook',
        'App\Monitor\Interfaces\CheckNotificationAbuse collection get',
        'App\Monitor\Interfaces\CheckProof collection get',
        'App\Payment\Ressource\PaymentItem collection get',
        'App\Payment\Ressource\PaymentPayment collection post',
        'App\Payment\Ressource\PaymentPayment item get',
        'App\Payment\Ressource\PaymentPeriod collection get',
        'App\Payment\Ressource\PaymentWeek item get',
        'App\Payment\Ressource\ValidationDocument collection post',
        'App\Price\Entity\Price collection get',
        'App\Price\Entity\Price collection round',
        'App\Price\Entity\Price item get',
        'App\PublicTransport\Entity\PTAccessibilityStatus collection get',
        'App\PublicTransport\Entity\PTAccessibilityStatus item get',
        'App\PublicTransport\Entity\PTArrival item get',
        'App\PublicTransport\Entity\PTCompany item get',
        'App\PublicTransport\Entity\PTDeparture item get',
        'App\PublicTransport\Entity\PTJourney collection checkThreshold',
        'App\PublicTransport\Entity\PTJourney collection get',
        'App\PublicTransport\Entity\PTJourney item get',
        'App\PublicTransport\Entity\PTLeg item get',
        'App\PublicTransport\Entity\PTLine item get',
        'App\PublicTransport\Entity\PTLineStop collection get',
        'App\PublicTransport\Entity\PTLineStop item get',
        'App\PublicTransport\Entity\PTLocality item get',
        'App\PublicTransport\Entity\PTStep item get',
        'App\PublicTransport\Entity\PTStop collection get',
        'App\PublicTransport\Entity\PTStop item get',
        'App\PublicTransport\Entity\PTTripPoint collection get',
        'App\PublicTransport\Entity\PTTripPoint item get',
        'App\Rdex\Entity\RdexConnection collection post',
        'App\Rdex\Entity\RdexJourney collection get',
        'App\Solidary\Entity\Need collection get',
        'App\Solidary\Entity\Need item get',
        'App\User\Entity\Car collection get',
        'App\User\Entity\IdentityProof collection ADMIN_post',
        'App\User\Entity\User collection checkPhoneToken',
        'App\User\Entity\User collection me',
        'App\User\Entity\User collection paymentProfile',
        'App\User\Entity\User collection unsubscribe',
        'App\User\Ressource\ProfileSummary item get',
        'App\User\Ressource\PublicProfile item get',
        'App\User\Ressource\SsoConnection collection get',
        'App\User\Ressource\UserUnderEighteen collection giveParentalConsent',
        'App\User\Ressource\UserUnderEighteen item getUserUnderEighteenByToken',
    ];

    private const OPEN_SUBRESOURCES = [
        'App\Community\Entity\Community images',
        'App\Editorial\Entity\Editorial images',
        'App\Event\Entity\Event images',
        'App\RelayPoint\Entity\RelayPoint images',
        'App\RelayPoint\Entity\RelayPointType images',
        'App\User\Entity\User images',
    ];

    public function testEveryOperationIsProtectedOrListedAsOpen(): void
    {
        $open = [];
        foreach ($this->resources() as $class => $resource) {
            $attributes = $resource->attributes ?? [];
            foreach (['collection' => $resource->collectionOperations, 'item' => $resource->itemOperations] as $type => $operations) {
                $operations = $operations ?? ['all operations by default'];
                foreach ($operations as $name => $operation) {
                    $name = is_array($operation) ? $name : $operation;
                    $operation = (is_array($operation) ? $operation : []) + $attributes;
                    if (empty($operation['security']) && empty($operation['security_post_denormalize'])) {
                        $open[] = "{$class} {$type} {$name}";
                    }
                }
            }
        }
        sort($open);

        $this->assertSame(self::OPEN_OPERATIONS, $open);
    }

    public function testOnlyImagesAreOpenAsSubresources(): void
    {
        $reader = new AnnotationReader();
        $open = [];
        foreach (array_keys($this->resources()) as $class) {
            foreach ((new \ReflectionClass($class))->getProperties() as $property) {
                if ($reader->getPropertyAnnotation($property, ApiSubresource::class)) {
                    $open[] = "{$class} {$property->getName()}";
                }
            }
        }
        sort($open);

        $this->assertSame(self::OPEN_SUBRESOURCES, $open);
    }

    /**
     * @return ApiResource[]
     */
    private function resources(): array
    {
        $reader = new AnnotationReader();
        $source = dirname(__DIR__, 2).'/src';
        $resources = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ('php' !== $file->getExtension() || false === strpos(file_get_contents($file->getPathname()), '@ApiResource')) {
                continue;
            }
            $class = 'App'.str_replace('/', '\\', substr($file->getPathname(), strlen($source), -4));
            if ($resource = $reader->getClassAnnotation(new \ReflectionClass($class), ApiResource::class)) {
                $resources[$class] = $resource;
            }
        }
        $this->assertGreaterThan(100, count($resources));

        return $resources;
    }
}
