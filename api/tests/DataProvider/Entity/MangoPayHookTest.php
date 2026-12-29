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

namespace App\DataProvider\Entity;

use App\DataProvider\Ressource\Hook;
use App\DataProvider\Ressource\MangoPayHook;
use App\Payment\Exception\PaymentException;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversDefaultClass \App\DataProvider\Entity\MangoPayProvider
 */
class MangoPayHookTest extends TestCase
{
    /**
     * @dataProvider notifications
     */
    public function testTheStatusIsTheOneOfMangoPay(string $event, string $status, int $expected)
    {
        $this->assertSame($expected, $this->handle($event, $status)->getStatus());
    }

    public function notifications(): array
    {
        return [
            [MangoPayHook::PAYIN_SUCCEEDED, 'SUCCEEDED', Hook::STATUS_SUCCESS],
            [MangoPayHook::PAYIN_SUCCEEDED, 'FAILED', Hook::STATUS_FAILED],
            [MangoPayHook::PAYIN_FAILED, 'SUCCEEDED', Hook::STATUS_SUCCESS],
            [MangoPayHook::VALIDATION_SUCCEEDED, 'VALIDATED', Hook::STATUS_SUCCESS],
            [MangoPayHook::VALIDATION_SUCCEEDED, 'REFUSED', Hook::STATUS_FAILED],
            [MangoPayHook::VALIDATION_OUTDATED, 'OUT_OF_DATE', Hook::STATUS_OUTDATED_RESSOURCE],
        ];
    }

    public function testAPendingPaymentIsNotChanged()
    {
        $this->expectException(PaymentException::class);

        $this->handle(MangoPayHook::PAYIN_SUCCEEDED, 'CREATED');
    }

    private function handle(string $event, string $status): Hook
    {
        $provider = $this->getMockBuilder(MangoPayProvider::class)->disableOriginalConstructor()->onlyMethods(['getPayInStatus', 'getKycDocument'])->getMock();
        $provider->method('getPayInStatus')->willReturn($status);
        $provider->method('getKycDocument')->willReturn(['Status' => $status]);
        $hook = new MangoPayHook();
        $hook->setEventType($event);
        $hook->setRessourceId('1');

        return $provider->handleHook($hook);
    }
}
