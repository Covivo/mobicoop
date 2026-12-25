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

namespace App\Upload\Service;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

/**
 * @internal
 *
 * @coversDefaultClass \App\Upload\Service\UploadedFileChecker
 */
class UploadedFileCheckerTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private $checker;
    private $files = [];

    protected function setUp(): void
    {
        $this->checker = new UploadedFileChecker();
    }

    protected function tearDown(): void
    {
        array_map('unlink', $this->files);
    }

    /**
     * @dataProvider acceptedFiles
     */
    public function testAcceptsExpectedFiles(string $name, string $profile, string $extension)
    {
        $this->assertSame($extension, $this->checker->check($this->file($name, base64_decode(self::PNG)), $profile));
    }

    public function acceptedFiles(): array
    {
        return [
            ['photo.png', UploadedFileChecker::PROFILE_IMAGE, 'png'],
            ['photo.JPG', UploadedFileChecker::PROFILE_IMAGE, 'jpg'],
            ['photo.jfif', UploadedFileChecker::PROFILE_IMAGE, 'jfif'],
            ['blob', UploadedFileChecker::PROFILE_IMAGE, 'png'],
            ['card.pdf', UploadedFileChecker::PROFILE_DOCUMENT, 'pdf'],
            ['card.heic', UploadedFileChecker::PROFILE_DOCUMENT, 'heic'],
            ['users.csv', UploadedFileChecker::PROFILE_DATA, 'csv'],
        ];
    }

    /**
     * @dataProvider refusedNames
     */
    public function testRefusesOtherExtensionsForEveryProfile(string $name)
    {
        foreach ([UploadedFileChecker::PROFILE_IMAGE, UploadedFileChecker::PROFILE_DOCUMENT, UploadedFileChecker::PROFILE_DATA] as $profile) {
            try {
                $this->checker->check($this->file($name, base64_decode(self::PNG).'<?php echo 1;'), $profile);
                $this->fail($name.' accepted for '.$profile);
            } catch (UnsupportedMediaTypeHttpException $e) {
                $this->assertSame(415, $e->getStatusCode());
            }
        }
    }

    public function refusedNames(): array
    {
        return [['a.php'], ['a.pHp'], ['a.php5'], ['a.png.php'], ['a.phtml'], ['a.phar'], ['.htaccess'], ['a.svg'], ['a.html'], ['a.php ']];
    }

    public function testRefusesAnImageWithoutImageContent()
    {
        $this->expectException(UnsupportedMediaTypeHttpException::class);
        $this->checker->check($this->file('a.png', '<?php echo 1;'), UploadedFileChecker::PROFILE_IMAGE);
    }

    public function testRemovesFoldersFromNames()
    {
        $this->assertSame('icon.png', $this->checker->checkName('../../../icon.png'));
        $this->assertSame('icon.png', $this->checker->checkName('..\\..\\icon.png'));
        $this->assertSame('my-event-1.jpg', $this->checker->checkName('my-event-1.jpg'));
    }

    /**
     * @dataProvider refusedBaseNames
     */
    public function testRefusesDangerousNames(string $name)
    {
        $this->expectException(UnsupportedMediaTypeHttpException::class);
        $this->checker->checkName($name);
    }

    public function refusedBaseNames(): array
    {
        return [['../../../trave.php'], ['a.php.png'], ['a.PHP7'], ['.htaccess'], ['..'], ['a/..'], [''], ["a\0.png"]];
    }

    private function file(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content);
        $this->files[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }
}
