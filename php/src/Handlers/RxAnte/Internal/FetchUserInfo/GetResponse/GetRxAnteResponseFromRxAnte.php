<?php

declare(strict_types=1);

namespace RxAnte\OAuth\Handlers\RxAnte\Internal\FetchUserInfo\GetResponse;

use GuzzleHttp\RequestOptions;
use Hyperf\Guzzle\ClientFactory;
use Lcobucci\JWT\UnencryptedToken as JwtToken;
use RxAnte\OAuth\Handlers\RxAnte\WellKnownRepository;

readonly class GetRxAnteResponseFromRxAnte implements GetRxAnteResponse
{
    /**
     * On a cold well-known cache the lock holder makes two sequential
     * requests (well-known, then userinfo), each bounded by TIMEOUT_SECONDS.
     * Their sum must stay well under RedisUserInfoFetchLock's 60 second
     * expiry. Otherwise a second request can take the lock while this one is
     * still waiting on the auth server.
     */
    private const CONNECT_TIMEOUT_SECONDS = 5;

    private const TIMEOUT_SECONDS = 20;

    public function __construct(
        private ClientFactory $clientFactory,
        private WellKnownRepository $wellKnownRepository,
    ) {
    }

    public function get(JwtToken $jwt): RxAnteResponseWrapper
    {
        $response = $this->clientFactory->create()->get(
            $this->wellKnownRepository->get()->userinfoEndpoint,
            [
                RequestOptions::HEADERS => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $jwt->toString(),
                ],
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::CONNECT_TIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
                RequestOptions::TIMEOUT => self::TIMEOUT_SECONDS,
            ],
        );

        return new RxAnteResponseWrapper(new RxAnteResponse(
            $response->getStatusCode(),
            (string) $response->getBody(),
        ));
    }
}
