<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\MultiFactorAuth\Business\Limiter;

use Generated\Shared\Transfer\SecurityCheckAttemptContextTransfer;
use Spryker\Client\SecurityBlocker\SecurityBlockerClientInterface;
use Spryker\Zed\MultiFactorAuth\MultiFactorAuthConfig;

class CodeSendLimiter implements CodeSendLimiterInterface
{
    protected const string SECURITY_CHECK_TYPE_CUSTOMER = 'multi_factor_auth:customer_code_send';

    protected const string SECURITY_CHECK_TYPE_USER = 'multi_factor_auth:user_code_send';

    protected const string IDENTIFIER_PATTERN_CUSTOMER = 'customer:%d';

    protected const string IDENTIFIER_PATTERN_USER = 'user:%d';

    public function __construct(
        protected SecurityBlockerClientInterface $securityBlockerClient,
        protected MultiFactorAuthConfig $multiFactorAuthConfig
    ) {
    }

    public function reserveCustomerCodeSend(int $idCustomer): bool
    {
        return $this->reserveAttempt(
            static::SECURITY_CHECK_TYPE_CUSTOMER,
            sprintf(static::IDENTIFIER_PATTERN_CUSTOMER, $idCustomer),
            $this->multiFactorAuthConfig->getCustomerCodeSendLimit(),
            $this->multiFactorAuthConfig->getCustomerCodeSendLimitTtl(),
        );
    }

    public function reserveUserCodeSend(int $idUser): bool
    {
        return $this->reserveAttempt(
            static::SECURITY_CHECK_TYPE_USER,
            sprintf(static::IDENTIFIER_PATTERN_USER, $idUser),
            $this->multiFactorAuthConfig->getUserCodeSendLimit(),
            $this->multiFactorAuthConfig->getUserCodeSendLimitTtl(),
        );
    }

    protected function reserveAttempt(string $type, string $identifier, int $limit, int $ttl): bool
    {
        if ($limit <= 0) {
            return true;
        }

        $securityCheckAttemptContextTransfer = (new SecurityCheckAttemptContextTransfer())
            ->setType($type)
            ->setIdentifier($identifier)
            ->setTtl($ttl);

        return $this->securityBlockerClient
            ->incrementAttemptCount($securityCheckAttemptContextTransfer)
            ->getNumberOfAttemptsOrFail() <= $limit;
    }
}
