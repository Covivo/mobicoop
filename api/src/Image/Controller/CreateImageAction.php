<?php

/**
 * Copyright (c) 2018, MOBICOOP. All rights reserved.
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

namespace App\Image\Controller;

use App\Action\Event\ActionEvent;
use App\Action\Repository\ActionRepository;
use App\Image\Entity\Image;
use App\Image\Service\ImageManager;
use App\Image\Service\ImageOwnerAccess;
use App\TranslatorTrait;
use App\Upload\Service\UploadedFileChecker;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class CreateImageAction
{
    use TranslatorTrait;
    private $imageManager;
    private $logger;
    private $actionRepository;
    private $eventDispatcher;
    private $uploadedFileChecker;
    private $imageOwnerAccess;

    public function __construct(ImageManager $imageManager, LoggerInterface $logger, ActionRepository $actionRepository, EventDispatcherInterface $eventDispatcher, UploadedFileChecker $uploadedFileChecker, ImageOwnerAccess $imageOwnerAccess)
    {
        $this->imageManager = $imageManager;
        $this->logger = $logger;
        $this->actionRepository = $actionRepository;
        $this->eventDispatcher = $eventDispatcher;
        $this->uploadedFileChecker = $uploadedFileChecker;
        $this->imageOwnerAccess = $imageOwnerAccess;
    }

    public function __invoke(Request $request): Image
    {
        if (is_null($request)) {
            throw new \InvalidArgumentException($this->translator->trans('Bad request'));
        }
        $image = new Image();

        foreach ($request->files->all() as $file) {
            $this->uploadedFileChecker->check($file, UploadedFileChecker::PROFILE_IMAGE);
        }

        // check if file is present
        if ($request->files->get('userFile') && $request->request->get('userId')) {
            // User image
            $image->setUserFile($request->files->get('userFile'));
            $image->setUserId($request->request->get('userId'));
        } elseif ($request->files->get('communityFile') && $request->request->get('communityId')) {
            // Community image
            $image->setCommunityFile($request->files->get('communityFile'));
            $image->setCommunityId($request->request->get('communityId'));
        } elseif ($request->files->get('eventFile') && $request->request->get('eventId')) {
            // Event image
            $image->setEventFile($request->files->get('eventFile'));
            $image->setEventId($request->request->get('eventId'));
        } elseif ($request->files->get('relayPointFile') && $request->request->get('relayPointId')) {
            // RelayPoint image
            $image->setRelayPointFile($request->files->get('relayPointFile'));
            $image->setRelayPointId($request->request->get('relayPointId'));
        } elseif ($request->files->get('relayPointTypeFile') && $request->request->get('relayPointTypeId')) {
            // RelayPointType image
            $image->setRelayPointTypeFile($request->files->get('relayPointTypeFile'));
            $image->setRelayPointTypeId($request->request->get('relayPointTypeId'));
        } elseif ($request->files->get('campaignFile') && $request->request->get('campaignId')) {
            // Campaign image
            $image->setCampaignFile($request->files->get('campaignFile'));
            $image->setCampaignId($request->request->get('campaignId'));
        } elseif ($request->files->get('badgeIconFile') && $request->request->get('badgeIconId')) {
            // Badge icon
            $image->setBadgeIconFile($request->files->get('badgeIconFile'));
            $image->setBadgeIconId($request->request->get('badgeIconId'));
        } elseif ($request->files->get('badgeDecoratedIconFile') && $request->request->get('badgeDecoratedIconId')) {
            // Badge decorated icon
            $image->setBadgeDecoratedIconFile($request->files->get('badgeDecoratedIconFile'));
            $image->setBadgeDecoratedIconId($request->request->get('badgeDecoratedIconId'));
        } elseif ($request->files->get('badgeImageFile') && $request->request->get('badgeImageId')) {
            // Badge image
            $image->setBadgeImageFile($request->files->get('badgeImageFile'));
            $image->setBadgeImageId($request->request->get('badgeImageId'));
        } elseif ($request->files->get('badgeImageLightFile') && $request->request->get('badgeImageLightId')) {
            // Badge image light
            $image->setBadgeImageLightFile($request->files->get('badgeImageLightFile'));
            $image->setBadgeImageLightId($request->request->get('badgeImageLightId'));
        } elseif ($request->files->get('editorialFile') && $request->request->get('editorialId')) {
            // editorial image
            $image->setEditorialFile($request->files->get('editorialFile'));
            $image->setEditorialId($request->request->get('editorialId'));
        } elseif ($request->files->get('structureFile') && $request->request->get('structureId')) {
            // structure image
            $image->setStructureFile($request->files->get('structureFile'));
            $image->setStructureId($request->request->get('structureId'));
        } else {
            throw new BadRequestHttpException('A valid file is required');
        }

        $image->setName($request->request->get('name'));
        $image->setOriginalName($request->request->get('originalName'));
        $image->setTitle($request->request->get('title'));
        $image->setAlt($request->request->get('alt'));
        $image->setCropX1($request->request->get('cropX1'));
        $image->setCropX2($request->request->get('cropX2'));
        $image->setCropY1($request->request->get('cropY1'));
        $image->setCropY2($request->request->get('cropY2'));

        // we search the future owner of the image (user ? event ?...)
        if ($owner = $this->imageManager->getOwner($image)) {
            if (!$this->imageOwnerAccess->canManageImagesOf($owner)) {
                throw new AccessDeniedHttpException('Images of this item cannot be changed');
            }

            if (!is_null($image->getBadgeIconId())) {
                $image->setBadgeIcon($owner);
            } elseif (!is_null($image->getBadgeDecoratedIconId())) {
                $image->setBadgeDecoratedIcon($owner);
            } elseif (!is_null($image->getBadgeImageId())) {
                $image->setBadgeImage($owner);
            } elseif (!is_null($image->getBadgeImageLightId())) {
                $image->setBadgeImageLight($owner);
            } else {
                // we associate the owner and the image
                $owner->addImage($image);
            }

            // we search the position of the image if not provided
            if (is_null($image->getPosition())) {
                $image->setPosition($this->imageManager->getNextPosition($image));
            } else {
                // the image position is provided, we remove the existing image at this position
                $this->imageManager->removeImageAtPosition($owner, $image->getPosition());
            }

            // we rename the image depending on the owner
            $image->setFileName($this->imageManager->generateFilename($image));
            if (is_null($image->getName())) {
                $image->setName($image->getFileName());
            }
        }

        //  we dispatch the gamification event associated
        if ($image->getUser()) {
            $action = $this->actionRepository->findOneBy(['name' => 'user_avatar_uploaded']);
            $actionEvent = new ActionEvent($action, $image->getUser());
            $this->eventDispatcher->dispatch($actionEvent, ActionEvent::NAME);
        }

        return $image;
    }
}
