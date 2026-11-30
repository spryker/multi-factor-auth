<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Shared\MultiFactorAuth\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\MultiFactorAuthCodeTransfer;
use Generated\Shared\Transfer\SecurityCheckAttemptContextTransfer;
use Generated\Shared\Transfer\UserTransfer;
use Orm\Zed\MultiFactorAuth\Persistence\SpyCustomerMultiFactorAuthCodesAttemptsQuery;
use Orm\Zed\MultiFactorAuth\Persistence\SpyCustomerMultiFactorAuthCodesQuery;
use Orm\Zed\MultiFactorAuth\Persistence\SpyCustomerMultiFactorAuthQuery;
use Orm\Zed\MultiFactorAuth\Persistence\SpyUserMultiFactorAuthCodesAttemptsQuery;
use Orm\Zed\MultiFactorAuth\Persistence\SpyUserMultiFactorAuthCodesQuery;
use Orm\Zed\MultiFactorAuth\Persistence\SpyUserMultiFactorAuthQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Client\SecurityBlocker\SecurityBlockerConfig;
use Spryker\Zed\MultiFactorAuth\MultiFactorAuthConfig;
use SprykerTest\Shared\Testify\Helper\DataCleanupHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

class MultiFactorAuthDataHelper extends Module
{
    use LocatorHelperTrait;
    use DataCleanupHelperTrait;

    /**
     * @var string
     */
    protected const COL_CODE = 'code';

    protected const string CODE_SEND_LIMIT_COUNTER_KEY_PATTERN = 'kv:multi_factor_auth:*_code_send:*';

    protected const string SECURITY_CHECK_TYPE_CUSTOMER_CODE_SEND = 'multi_factor_auth:customer_code_send';

    protected const string SECURITY_CHECK_TYPE_USER_CODE_SEND = 'multi_factor_auth:user_code_send';

    protected const string IDENTIFIER_PATTERN_CUSTOMER_CODE_SEND = 'customer:%d';

    protected const string IDENTIFIER_PATTERN_USER_CODE_SEND = 'user:%d';

    public function getMultiFactorAuthCode(string $email, string $type): MultiFactorAuthCodeTransfer
    {
        $codeEntity = SpyCustomerMultiFactorAuthCodesQuery::create()
            ->useSpyCustomerMultiFactorAuthQuery()
                ->filterByType($type)
                ->useSpyCustomerQuery()
                    ->filterByEmail($email)
                ->endUse()
            ->endUse()
            ->orderByIdCustomerMultiFactorAuthCode(Criteria::DESC)
            ->select([static::COL_CODE])
            ->findOne();

        $this->cleanUpCodeSendLimitCounters();

        return (new MultiFactorAuthCodeTransfer())->setCode($codeEntity);
    }

    public function getUserMultiFactorAuthCode(string $username, string $type): MultiFactorAuthCodeTransfer
    {
        $codeEntity = SpyUserMultiFactorAuthCodesQuery::create()
            ->useSpyUserMultiFactorAuthQuery()
                ->filterByType($type)
                ->useSpyUserQuery()
                    ->filterByUsername($username)
                ->endUse()
            ->endUse()
            ->orderByIdUserMultiFactorAuthCode(Criteria::DESC)
            ->select([static::COL_CODE])
            ->findOne();

        $this->cleanUpCodeSendLimitCounters();

        return (new MultiFactorAuthCodeTransfer())->setCode($codeEntity);
    }

    public function cleanUpMultiFactorAuthCode(string $code): void
    {
        SpyCustomerMultiFactorAuthCodesAttemptsQuery::create()->deleteAll();

        SpyCustomerMultiFactorAuthCodesQuery::create()
            ->filterByCode($code)
            ->delete();

        $this->cleanUpCodeSendLimitCounters();
    }

    public function cleanUpUserMultiFactorAuthCode(string $code): void
    {
        SpyUserMultiFactorAuthCodesAttemptsQuery::create()->deleteAll();

        SpyUserMultiFactorAuthCodesQuery::create()
            ->filterByCode($code)
            ->delete();

        $this->cleanUpCodeSendLimitCounters();
    }

    public function cleanUpCustomerMultiFactorAuth(): void
    {
        SpyCustomerMultiFactorAuthCodesAttemptsQuery::create()->deleteAll();
        SpyCustomerMultiFactorAuthCodesQuery::create()->deleteAll();
        SpyCustomerMultiFactorAuthQuery::create()->deleteAll();

        $this->cleanUpCodeSendLimitCounters();
    }

    public function cleanUpUserMultiFactorAuth(): void
    {
        SpyUserMultiFactorAuthCodesAttemptsQuery::create()->deleteAll();
        SpyUserMultiFactorAuthCodesQuery::create()->deleteAll();
        SpyUserMultiFactorAuthQuery::create()->deleteAll();

        $this->cleanUpCodeSendLimitCounters();
    }

    public function haveReachedCustomerCodeSendLimit(CustomerTransfer $customerTransfer): void
    {
        $multiFactorAuthConfig = new MultiFactorAuthConfig();

        $this->incrementCodeSendCounter(
            (new SecurityCheckAttemptContextTransfer())
                ->setType(static::SECURITY_CHECK_TYPE_CUSTOMER_CODE_SEND)
                ->setIdentifier(sprintf(static::IDENTIFIER_PATTERN_CUSTOMER_CODE_SEND, $customerTransfer->getIdCustomerOrFail()))
                ->setTtl($multiFactorAuthConfig->getCustomerCodeSendLimitTtl()),
            $multiFactorAuthConfig->getCustomerCodeSendLimit(),
        );
    }

    public function haveReachedUserCodeSendLimit(UserTransfer $userTransfer): void
    {
        $multiFactorAuthConfig = new MultiFactorAuthConfig();

        $this->incrementCodeSendCounter(
            (new SecurityCheckAttemptContextTransfer())
                ->setType(static::SECURITY_CHECK_TYPE_USER_CODE_SEND)
                ->setIdentifier(sprintf(static::IDENTIFIER_PATTERN_USER_CODE_SEND, $userTransfer->getIdUserOrFail()))
                ->setTtl($multiFactorAuthConfig->getUserCodeSendLimitTtl()),
            $multiFactorAuthConfig->getUserCodeSendLimit(),
        );
    }

    public function cleanUpCodeSendLimitCounters(): void
    {
        $securityBlockerConfig = new SecurityBlockerConfig();
        $redisClient = $this->getLocator()->redis()->client();
        $connectionKey = $securityBlockerConfig->getRedisConnectionKey();
        $redisClient->setupConnection($connectionKey, $securityBlockerConfig->getRedisConnectionConfiguration());

        $counterKeys = $redisClient->keys($connectionKey, static::CODE_SEND_LIMIT_COUNTER_KEY_PATTERN);

        if ($counterKeys === []) {
            return;
        }

        $redisClient->del($connectionKey, $counterKeys);
    }

    protected function incrementCodeSendCounter(SecurityCheckAttemptContextTransfer $securityCheckAttemptContextTransfer, int $times): void
    {
        $securityBlockerClient = $this->getLocator()->securityBlocker()->client();

        for ($i = 0; $i < $times; $i++) {
            $securityBlockerClient->incrementAttemptCount($securityCheckAttemptContextTransfer);
        }
    }
}
