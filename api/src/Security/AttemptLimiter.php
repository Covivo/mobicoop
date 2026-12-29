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

use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Limits the wrong codes given for one subject (an account, a phone, a consent request), so that a short code
 * cannot be guessed.
 */
class AttemptLimiter
{
    public const MAX_FAILURES = 5;
    public const PERIOD = 900;

    private $cache;

    public function __construct(CacheItemPoolInterface $cache)
    {
        $this->cache = $cache;
    }

    public function isBlocked(string $action, string $subject): bool
    {
        return $this->failures($this->item($action, $subject))['count'] >= self::MAX_FAILURES;
    }

    public function fail(string $action, string $subject): void
    {
        $item = $this->item($action, $subject);
        $failures = $this->failures($item);
        ++$failures['count'];

        $item->set($failures);
        $item->expiresAfter(max(1, $failures['until'] - time()));
        $this->cache->save($item);
    }

    public function reset(string $action, string $subject): void
    {
        $this->cache->deleteItem($this->key($action, $subject));
    }

    private function failures(CacheItemInterface $item): array
    {
        $failures = $item->isHit() ? $item->get() : null;

        return is_array($failures) && $failures['until'] > time() ? $failures : ['count' => 0, 'until' => time() + self::PERIOD];
    }

    private function item(string $action, string $subject): CacheItemInterface
    {
        return $this->cache->getItem($this->key($action, $subject));
    }

    private function key(string $action, string $subject): string
    {
        return 'attempts_'.hash('sha256', $action.'|'.mb_strtolower(trim($subject)));
    }
}
