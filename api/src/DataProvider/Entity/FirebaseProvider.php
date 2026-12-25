<?php

/**
 * Copyright (c) 2020, MOBICOOP. All rights reserved.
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

use App\Communication\Entity\Push;
use App\DataProvider\Interfaces\ProviderInterface;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;

/**
 * Firebase management service.
 *
 * @author Sylvain Briat <sylvain.briat@mobicoop.org>
 */
class FirebaseProvider implements ProviderInterface
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const SEND_URL = 'https://fcm.googleapis.com/v1/projects/%s/messages:send';
    private const TOKEN_VALIDITY = 3600;

    private $serviceAccount;
    private $client;

    /**
     * @param string $serviceAccount Path of the service account key file
     */
    public function __construct($serviceAccount, ?Client $client = null)
    {
        if (!is_file($serviceAccount)) {
            throw new \InvalidArgumentException('Key file could not be found', 1);
        }
        $this->serviceAccount = json_decode(file_get_contents($serviceAccount), true);
        $this->client = $client ?? new Client(['timeout' => 10]);
    }

    public function postCollection(Push $push)
    {
        $accessToken = null;
        foreach ($push->getRecipientDeviceIds() as $recipientId) {
            $accessToken = $accessToken ?? $this->getAccessToken();
            $this->client->request('POST', sprintf(self::SEND_URL, $this->serviceAccount['project_id']), [
                'headers' => ['Authorization' => 'Bearer '.$accessToken],
                'json' => ['message' => [
                    'token' => $recipientId,
                    'notification' => ['title' => $push->getTitle(), 'body' => $push->getMessage()],
                ]],
                'http_errors' => false,
            ]);
        }

        // todo : get the response and treat the bad device ids
        return new Response();
    }

    public function getCollection(string $class, string $apikey, array $params) {}

    public function getItem(string $class, string $apikey, array $params) {}

    public function deserialize(string $class, array $data)
    {
        $this->logger->info('Firebase API return');
    }

    private function getAccessToken(): string
    {
        $now = time();
        $response = $this->client->request('POST', self::TOKEN_URL, ['form_params' => [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => JWT::encode([
                'iss' => $this->serviceAccount['client_email'],
                'scope' => self::SCOPE,
                'aud' => self::TOKEN_URL,
                'iat' => $now,
                'exp' => $now + self::TOKEN_VALIDITY,
            ], $this->serviceAccount['private_key'], 'RS256'),
        ]]);

        return json_decode((string) $response->getBody(), true)['access_token'];
    }
}
