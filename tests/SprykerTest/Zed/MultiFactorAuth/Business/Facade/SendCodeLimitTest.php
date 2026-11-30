<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\MultiFactorAuth\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\MultiFactorAuthCodeCriteriaTransfer;
use Generated\Shared\Transfer\MultiFactorAuthTransfer;
use Generated\Shared\Transfer\SecurityCheckAttemptContextTransfer;
use Generated\Shared\Transfer\SecurityCheckAttemptResponseTransfer;
use Generated\Shared\Transfer\UserTransfer;
use Spryker\Client\SecurityBlocker\SecurityBlockerClientInterface;
use Spryker\Shared\MultiFactorAuth\MultiFactorAuthConstants;
use Spryker\Zed\MultiFactorAuth\MultiFactorAuthDependencyProvider;
use SprykerTest\Zed\MultiFactorAuth\MultiFactorAuthBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group MultiFactorAuth
 * @group Business
 * @group Facade
 * @group SendCodeLimitTest
 * Add your own group annotations below this line
 */
class SendCodeLimitTest extends Unit
{
    protected const int CODE_SEND_LIMIT = 3;

    protected const int CODE_SEND_LIMIT_TTL = 900;

    protected MultiFactorAuthBusinessTester $tester;

    public function testSendCustomerCodeReportsLimitReachedAndSavesNoCodeWhenCustomerExceededTheCodeSendLimit(): void
    {
        // Arrange
        $customerTransfer = $this->haveCustomerWithActiveEmailMultiFactorAuth();
        $this->mockSecurityBlockerAttemptCount(static::CODE_SEND_LIMIT + 1, 'multi_factor_auth:customer_code_send', sprintf('customer:%d', $customerTransfer->getIdCustomerOrFail()));

        // Act
        $multiFactorAuthTransfer = $this->tester->getFacade()->sendCustomerCode($this->createCustomerMultiFactorAuthTransfer($customerTransfer));

        // Assert
        $this->assertTrue($multiFactorAuthTransfer->getIsCodeSendLimitReached());
        $this->assertNull($this->findLatestCustomerCodeId($customerTransfer));
    }

    public function testSendCustomerCodeSavesCodeWhenCustomerReachedButDidNotExceedTheCodeSendLimit(): void
    {
        // Arrange
        $customerTransfer = $this->haveCustomerWithActiveEmailMultiFactorAuth();
        $this->mockSecurityBlockerAttemptCount(static::CODE_SEND_LIMIT, 'multi_factor_auth:customer_code_send', sprintf('customer:%d', $customerTransfer->getIdCustomerOrFail()));

        // Act
        $multiFactorAuthTransfer = $this->tester->getFacade()->sendCustomerCode($this->createCustomerMultiFactorAuthTransfer($customerTransfer));

        // Assert
        $this->assertFalse($multiFactorAuthTransfer->getIsCodeSendLimitReached());
        $this->assertNotNull($this->findLatestCustomerCodeId($customerTransfer));
    }

    public function testSendUserCodeReportsLimitReachedAndSavesNoCodeWhenUserExceededTheCodeSendLimit(): void
    {
        // Arrange
        $userTransfer = $this->haveUserWithActiveEmailMultiFactorAuth();
        $this->mockSecurityBlockerAttemptCount(static::CODE_SEND_LIMIT + 1, 'multi_factor_auth:user_code_send', sprintf('user:%d', $userTransfer->getIdUserOrFail()));

        // Act
        $multiFactorAuthTransfer = $this->tester->getFacade()->sendUserCode($this->createUserMultiFactorAuthTransfer($userTransfer));

        // Assert
        $this->assertTrue($multiFactorAuthTransfer->getIsCodeSendLimitReached());
        $this->assertNull($this->findLatestUserCodeId($userTransfer));
    }

    public function testSendUserCodeSavesCodeWhenUserReachedButDidNotExceedTheCodeSendLimit(): void
    {
        // Arrange
        $userTransfer = $this->haveUserWithActiveEmailMultiFactorAuth();
        $this->mockSecurityBlockerAttemptCount(static::CODE_SEND_LIMIT, 'multi_factor_auth:user_code_send', sprintf('user:%d', $userTransfer->getIdUserOrFail()));

        // Act
        $multiFactorAuthTransfer = $this->tester->getFacade()->sendUserCode($this->createUserMultiFactorAuthTransfer($userTransfer));

        // Assert
        $this->assertFalse($multiFactorAuthTransfer->getIsCodeSendLimitReached());
        $this->assertNotNull($this->findLatestUserCodeId($userTransfer));
    }

    public function testSendCustomerCodeCountsTheCodeSendLimitPerCustomer(): void
    {
        // Arrange
        $limitedCustomerTransfer = $this->haveCustomerWithActiveEmailMultiFactorAuth();
        $otherCustomerTransfer = $this->haveCustomerWithActiveEmailMultiFactorAuth();
        $this->mockSecurityBlockerAttemptCountByIdentifier([sprintf('customer:%d', $limitedCustomerTransfer->getIdCustomerOrFail()) => static::CODE_SEND_LIMIT + 1]);

        // Act
        $limitedMultiFactorAuthTransfer = $this->tester->getFacade()->sendCustomerCode($this->createCustomerMultiFactorAuthTransfer($limitedCustomerTransfer));
        $otherMultiFactorAuthTransfer = $this->tester->getFacade()->sendCustomerCode($this->createCustomerMultiFactorAuthTransfer($otherCustomerTransfer));

        // Assert
        $this->assertTrue($limitedMultiFactorAuthTransfer->getIsCodeSendLimitReached());
        $this->assertFalse($otherMultiFactorAuthTransfer->getIsCodeSendLimitReached());
    }

    protected function haveCustomerWithActiveEmailMultiFactorAuth(): CustomerTransfer
    {
        $this->tester->setDependency(MultiFactorAuthDependencyProvider::PLUGINS_CUSTOMER_SEND_STRATEGY, []);
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->getFacade()->activateCustomerMultiFactorAuth(
            $this->createCustomerMultiFactorAuthTransfer($customerTransfer),
        );

        return $customerTransfer;
    }

    protected function haveUserWithActiveEmailMultiFactorAuth(): UserTransfer
    {
        $this->tester->setDependency(MultiFactorAuthDependencyProvider::PLUGINS_USER_SEND_STRATEGY, []);
        $userTransfer = $this->tester->haveUser();
        $this->tester->getFacade()->activateUserMultiFactorAuth(
            $this->createUserMultiFactorAuthTransfer($userTransfer),
        );

        return $userTransfer;
    }

    protected function createCustomerMultiFactorAuthTransfer(CustomerTransfer $customerTransfer): MultiFactorAuthTransfer
    {
        return (new MultiFactorAuthTransfer())
            ->setCustomer($customerTransfer)
            ->setType(MultiFactorAuthBusinessTester::TYPE_EMAIL)
            ->setStatus(MultiFactorAuthConstants::STATUS_ACTIVE);
    }

    protected function createUserMultiFactorAuthTransfer(UserTransfer $userTransfer): MultiFactorAuthTransfer
    {
        return (new MultiFactorAuthTransfer())
            ->setUser($userTransfer)
            ->setType(MultiFactorAuthBusinessTester::TYPE_EMAIL)
            ->setStatus(MultiFactorAuthConstants::STATUS_ACTIVE);
    }

    protected function mockSecurityBlockerAttemptCount(int $numberOfAttempts, string $expectedType, string $expectedIdentifier): void
    {
        $securityBlockerClientMock = $this->createMock(SecurityBlockerClientInterface::class);
        $securityBlockerClientMock->expects($this->once())
            ->method('incrementAttemptCount')
            ->with($this->callback(function (SecurityCheckAttemptContextTransfer $securityCheckAttemptContextTransfer) use ($expectedType, $expectedIdentifier): bool {
                return $securityCheckAttemptContextTransfer->getType() === $expectedType
                    && $securityCheckAttemptContextTransfer->getIdentifier() === $expectedIdentifier
                    && $securityCheckAttemptContextTransfer->getTtl() === static::CODE_SEND_LIMIT_TTL;
            }))
            ->willReturn((new SecurityCheckAttemptResponseTransfer())->setNumberOfAttempts($numberOfAttempts));

        $this->tester->setDependency(MultiFactorAuthDependencyProvider::CLIENT_SECURITY_BLOCKER, $securityBlockerClientMock);
    }

    /**
     * @param array<string, int> $numberOfAttemptsByIdentifier
     */
    protected function mockSecurityBlockerAttemptCountByIdentifier(array $numberOfAttemptsByIdentifier): void
    {
        $securityBlockerClientMock = $this->createMock(SecurityBlockerClientInterface::class);
        $securityBlockerClientMock->method('incrementAttemptCount')
            ->willReturnCallback(function (SecurityCheckAttemptContextTransfer $securityCheckAttemptContextTransfer) use ($numberOfAttemptsByIdentifier): SecurityCheckAttemptResponseTransfer {
                return (new SecurityCheckAttemptResponseTransfer())
                    ->setNumberOfAttempts($numberOfAttemptsByIdentifier[$securityCheckAttemptContextTransfer->getIdentifierOrFail()] ?? 1);
            });

        $this->tester->setDependency(MultiFactorAuthDependencyProvider::CLIENT_SECURITY_BLOCKER, $securityBlockerClientMock);
    }

    protected function findLatestCustomerCodeId(CustomerTransfer $customerTransfer): ?int
    {
        return $this->tester->getFacade()
            ->findCustomerMultiFactorAuthType((new MultiFactorAuthCodeCriteriaTransfer())->setCustomer($customerTransfer))
            ->getIdCode();
    }

    protected function findLatestUserCodeId(UserTransfer $userTransfer): ?int
    {
        return $this->tester->getFacade()
            ->findUserMultiFactorAuthType((new MultiFactorAuthCodeCriteriaTransfer())->setUser($userTransfer))
            ->getIdCode();
    }
}
