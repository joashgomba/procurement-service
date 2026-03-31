<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;

final class JwtVerifier
{
    private Configuration $config;

    public function __construct(string $secret)
    {
        $this->config = Configuration::forSymmetricSigner(
            new Sha256(),
            InMemory::plainText($secret)
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function decode(string $jwt): array
    {
        $token = $this->config->parser()->parse($jwt);
        if (!$token instanceof \Lcobucci\JWT\UnencryptedToken) {
            throw new \RuntimeException('Invalid JWT token type.');
        }

        if (!$token->verify($this->config->signer(), $this->config->verificationKey())) {
            throw new \RuntimeException('JWT signature verification failed.');
        }

        $claims = $token->claims();

        if ($claims->has('exp')) {
            $exp = $claims->get('exp');
            $expDt = $exp instanceof DateTimeImmutable
                ? $exp
                : (new DateTimeImmutable())->setTimestamp((int) $exp);

            if ($expDt < new DateTimeImmutable('now', new \DateTimeZone('UTC'))) {
                throw new \RuntimeException('JWT token expired.');
            }
        }

        return $claims->all();
    }
}
