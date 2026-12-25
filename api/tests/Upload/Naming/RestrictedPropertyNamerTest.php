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

namespace App\Upload\Naming;

use App\Image\Entity\Image;
use App\Upload\Service\UploadedFileChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;
use Symfony\Component\Yaml\Yaml;
use Vich\UploaderBundle\Mapping\PropertyMapping;

/**
 * @internal
 *
 * @coversDefaultClass \App\Upload\Naming\RestrictedPropertyNamer
 */
class RestrictedPropertyNamerTest extends TestCase
{
    public function testKeepsThePropertyNameAndTheExtension()
    {
        $this->assertSame('event-1.jpg.png', $this->name('event-1.jpg', 'photo.png'));
    }

    public function testKeepsTheFileInItsFolder()
    {
        $this->assertSame('icon.png', $this->name('../../icon', 'photo.png'));
    }

    /**
     * @dataProvider refused
     */
    public function testRefusesExecutableFiles(string $fileName, string $clientName)
    {
        $this->expectException(UnsupportedMediaTypeHttpException::class);
        $this->name($fileName, $clientName);
    }

    public function refused(): array
    {
        return [['icon', 'a.php'], ['avatar.jpg', 'a.png.php'], ['../../../trave.php', 'a.png'], ['q7.php', 'a.php']];
    }

    public function testEveryUploadMappingIsRestricted()
    {
        $config = Yaml::parseFile(dirname(__DIR__, 3).'/config/packages/vich_uploader.yaml');

        foreach ($config['vich_uploader']['mappings'] as $name => $mapping) {
            $this->assertSame(RestrictedPropertyNamer::class, $mapping['namer']['service'] ?? null, $name);
            $this->assertContains($mapping['namer']['options']['profile'] ?? null, ['image', 'document', 'data'], $name);
        }
    }

    private function name(string $fileName, string $clientName): string
    {
        $image = $this->createMock(Image::class);
        $image->method('getFileName')->willReturn($fileName);
        $file = new UploadedFile(dirname(__DIR__, 3).'/logo.png', $clientName, null, null, true);
        $mapping = $this->createMock(PropertyMapping::class);
        $mapping->method('getFile')->willReturn($file);

        $namer = new RestrictedPropertyNamer(new UploadedFileChecker());
        $namer->configure(['property' => 'fileName', 'profile' => 'image']);

        return $namer->name($image, $mapping);
    }
}
