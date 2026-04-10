<?php

namespace Flute\Modules\SteamFriends\Services;

use Flute\Core\Database\Entities\UserSocialNetwork;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class SteamFriendsService
{
    protected const CACHE_KEY = 'steam_friends';

    protected const CACHE_TTL = 60 * 60 * 12; // 12 hours

    /**
     * @return array{user: \Flute\Core\Database\Entities\User, friend_since: int}[]
     */
    public function getFriends(int $steamId): array
    {
        $friends = $this->getFriendsFromSteamId($steamId);

        if (empty($friends) || empty($friends['friendslist']['friends'])) {
            return [];
        }

        $friendMap = [];
        foreach ($friends['friendslist']['friends'] as $f) {
            $friendMap[$f['steamid']] = (int) ($f['friend_since'] ?? 0);
        }

        $steamIds = array_keys($friendMap);

        $userSocialNetworks = UserSocialNetwork::query()
            ->load('user')
            ->where('value', 'in', $steamIds)
            ->fetchAll();

        $result = [];
        foreach ($userSocialNetworks as $socialNetwork) {
            $result[] = [
                'user' => $socialNetwork->user,
                'friend_since' => $friendMap[$socialNetwork->value] ?? 0,
            ];
        }

        usort($result, static function ($a, $b) {
            $aOnline = $a['user']->isOnline() ? 1 : 0;
            $bOnline = $b['user']->isOnline() ? 1 : 0;

            if ($aOnline !== $bOnline) {
                return $bOnline - $aOnline;
            }

            return strcasecmp($a['user']->name, $b['user']->name);
        });

        return $result;
    }

    protected function getFriendsFromSteamId(int $steamId): array
    {
        return cache()->callback(
            self::CACHE_KEY . '_' . $steamId,
            static function () use ($steamId) {
                try {
                    $client = new Client();

                    $response = $client->get('https://api.steampowered.com/ISteamUser/GetFriendList/v1/', [
                        'query' => [
                            'key' => config('app.steam_api'),
                            'steamid' => $steamId,
                        ],
                    ]);

                    return json_decode($response->getBody()->getContents(), true);
                } catch (GuzzleException|\Throwable $e) {
                    if ($e instanceof GuzzleException && $e->getCode() === 401) {
                        return [];
                    }

                    logs()->error('Error getting friends list for Steam ID ' . $steamId . ': ' . $e->getMessage());

                    return [];
                }
            },
            self::CACHE_TTL,
        );
    }
}
