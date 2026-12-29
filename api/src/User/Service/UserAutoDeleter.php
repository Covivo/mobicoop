<?php

/**
 * Copyright (c) 2023, MOBICOOP. All rights reserved.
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

namespace App\User\Service;

use App\User\Entity\User;
use App\User\Event\AutoUnsubscribedEvent;
use App\User\Event\TooLongInactivityFirstWarningEvent;
use App\User\Event\TooLongInactivityLastWarningEvent;
use App\User\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * @author Maxime Bardot <maxime.bardot@mobicoop.org>
 * Enable/Disable : API .env USER_AUTO_DELETE_AFTER_INACTIVITY
 * First, it will compute the limit date before which it will delete the accounts. This date is Today - USER_AUTO_DELETE_PERIOD months (API .env)
 * Will auto delete account when :
 *      - user.last_activity_date IS NOT NULL AND user.last_activity_date <= AUTO_DELETE_DATE
 *      OR
 *      - user.last_activity_date IS NULL AND user.created_date <= AUTO_DELETE_DATE
 *
 * It will send a first warning at AUTO_DELETE_DATE - (AUTO_DELETE_DATE * 0.25) (i.e, if the LIMIT is 24 month, the first warning is send 6 months before)
 * It will send a first warning at AUTO_DELETE_DATE - (AUTO_DELETE_DATE * 0.042) (i.e, if the LIMIT is 24 month, the first warning is send 1 months before)
 */
class UserAutoDeleter
{
    public const FIRST_WARNING_RATIO = 0.25;
    public const LAST_WARNING_RATIO = 0.042;
    public const NB_DAYS_IN_A_MONTH = 30;

    private $_userRepository;
    private $_userManager;
    private $_eventDispatcher;
    private $_active;
    private $_period;
    private $_logger;

    public function __construct(
        LoggerInterface $logger,
        UserRepository $userRepository,
        UserManager $userManager,
        EventDispatcherInterface $eventDispatcher,
        bool $active,
        int $period
    ) {
        $this->_logger = $logger;
        $this->_active = $active;
        $this->_period = $period;
        $this->_userRepository = $userRepository;
        $this->_userManager = $userManager;
        $this->_eventDispatcher = $eventDispatcher;
    }

    public function autoDelete()
    {
        if (!$this->_active) {
            return;
        }
        $this->_sendWarnings();
        $this->_deleteAccounts();
    }

    public function getNbMonthOfInactivity(User $user): int
    {
        $diff = $this->_getReferenceDate($user)->diff(new \DateTime('now'));

        return floor((int) $diff->format('%a') / self::NB_DAYS_IN_A_MONTH);
    }

    public function getAutoDeleteDate(User $user): \DateTime
    {
        $lastActivityDate = clone $this->_getReferenceDate($user);

        return $lastActivityDate->modify('+ '.$this->_period.' month');
    }

    /**
     * A user who never had any activity is inactive since the creation of the account.
     */
    private function _getReferenceDate(User $user): \DateTimeInterface
    {
        return $user->getLastActivityDate() ?? $user->getCreatedDate();
    }

    private function _deleteAccounts()
    {
        $inactiveUsers = $this->_userRepository->findBeforeLastActivityDate($this->_computeReadyToBeDeletedLastConnexionDate());
        foreach ($inactiveUsers as $inactiveUser) {
            try {
                $this->_logger->info('Deleting User '.$inactiveUser->getId());
                $this->_eventDispatcher->dispatch(new AutoUnsubscribedEvent($inactiveUser), AutoUnsubscribedEvent::NAME);
                $this->_userManager->deleteUser($inactiveUser);
                $this->_logger->info('Deleted');
            } catch (\Exception $e) {
                $this->_logger->error('Error');
                $this->_logger->error($e->getMessage());
            }
        }
    }

    private function _sendWarnings()
    {
        $this->_sendFirstWarnings();
        $this->_sendLastWarnings();
    }

    private function _computeReadyToBeDeletedLastConnexionDate()
    {
        $lastConnexionDate = new \DateTime('now');
        $lastConnexionDate->modify('- '.$this->_period.' month');

        return $lastConnexionDate;
    }

    private function _computeFirstWarningLastConnexionDate()
    {
        $offsetInMonths = $this->_computeFirstWarningTimeOffsetInMonth();
        $lastConnexionDate = new \DateTime('now');
        $lastConnexionDate->modify('+ '.$offsetInMonths.' month');
        $lastConnexionDate->modify('- '.$this->_period.' month');

        return $lastConnexionDate;
    }

    private function _computeLastWarningLastConnexionDate()
    {
        $offsetInDays = $this->_computeLastWarningTimeOffsetInMonth();
        $lastConnexionDate = new \DateTime('now');
        $lastConnexionDate->modify('+ '.$offsetInDays.' day');
        $lastConnexionDate->modify('- '.$this->_period.' month');

        return $lastConnexionDate;
    }

    private function _sendFirstWarnings()
    {
        $inactiveUsers = $this->_getInactiveUsers($this->_computeFirstWarningLastConnexionDate());
        foreach ($inactiveUsers as $inactiveUser) {
            $event = new TooLongInactivityFirstWarningEvent($inactiveUser, $this->getNbMonthOfInactivity($inactiveUser), $this->getAutoDeleteDate($inactiveUser));
            $this->_eventDispatcher->dispatch($event, TooLongInactivityFirstWarningEvent::NAME);
        }
    }

    private function _sendLastWarnings()
    {
        $inactiveUsers = $this->_getInactiveUsers($this->_computeLastWarningLastConnexionDate());
        foreach ($inactiveUsers as $inactiveUser) {
            $event = new TooLongInactivityLastWarningEvent($inactiveUser, $this->getNbMonthOfInactivity($inactiveUser), $this->getAutoDeleteDate($inactiveUser));
            $this->_eventDispatcher->dispatch($event, TooLongInactivityLastWarningEvent::NAME);
        }
    }

    private function _computeFirstWarningTimeOffsetInMonth(): int
    {
        return floor($this->_period * self::FIRST_WARNING_RATIO);
    }

    private function _computeLastWarningTimeOffsetInMonth(): int
    {
        return floor($this->_period * self::LAST_WARNING_RATIO * self::NB_DAYS_IN_A_MONTH);
    }

    private function _getInactiveUsers(\DateTime $lastConnexionDate): array
    {
        return $this->_userRepository->findByLastActivityDate($lastConnexionDate);
    }
}
