<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\MultiFactorAuth\Business\Limiter;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\SecurityCheckAttemptResponseTransfer;
use Spryker\Client\SecurityBlocker\SecurityBlockerClientInterface;
use Spryker\Zed\MultiFactorAuth\Business\Limiter\CodeSendLimiter;
use Spryker\Zed\MultiFactorAuth\MultiFactorAuthConfig;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group MultiFactorAuth
 * @group Business
 * @group Limiter
 * @group CodeSendLimiterTest
 * Add your own group annotations below this line
 */
class CodeSendLimiterTest extends Unit
{
    protected const int CODE_SEND_LIMIT = 3;

    protected const int ID_CUSTOMER = 1;

    protected const int ID_USER = 1;

    /**
     * @dataProvider provideNumberOfAttemptsAroundTheLimit
     */
    public function testReserveCustomerCodeSendAllowsTheSendUpToAndIncludingTheLimit(int $numberOfAttempts, bool $expectedIsAllowed): void
    {
        // Arrange
        $codeSendLimiter = new CodeSendLimiter($this->createSecurityBlockerClientMock($numberOfAttempts), $this->createConfigMock(static::CODE_SEND_LIMIT));

        // Act
        $isAllowed = $codeSendLimiter->reserveCustomerCodeSend(static::ID_CUSTOMER);

        // Assert
        $this->assertSame($expectedIsAllowed, $isAllowed);
    }

    /**
     * @dataProvider provideNumberOfAttemptsAroundTheLimit
     */
    public function testReserveUserCodeSendAllowsTheSendUpToAndIncludingTheLimit(int $numberOfAttempts, bool $expectedIsAllowed): void
    {
        // Arrange
        $codeSendLimiter = new CodeSendLimiter($this->createSecurityBlockerClientMock($numberOfAttempts), $this->createConfigMock(static::CODE_SEND_LIMIT));

        // Act
        $isAllowed = $codeSendLimiter->reserveUserCodeSend(static::ID_USER);

        // Assert
        $this->assertSame($expectedIsAllowed, $isAllowed);
    }

    /**
     * @dataProvider provideDisabledLimits
     */
    public function testReserveCustomerCodeSendAllowsTheSendAndCountsNothingWhenTheLimitIsDisabled(int $disabledLimit): void
    {
        // Arrange
        $codeSendLimiter = new CodeSendLimiter($this->createNotCalledSecurityBlockerClientMock(), $this->createConfigMock($disabledLimit));

        // Act
        $isAllowed = $codeSendLimiter->reserveCustomerCodeSend(static::ID_CUSTOMER);

        // Assert
        $this->assertTrue($isAllowed);
    }

    /**
     * @dataProvider provideDisabledLimits
     */
    public function testReserveUserCodeSendAllowsTheSendAndCountsNothingWhenTheLimitIsDisabled(int $disabledLimit): void
    {
        // Arrange
        $codeSendLimiter = new CodeSendLimiter($this->createNotCalledSecurityBlockerClientMock(), $this->createConfigMock($disabledLimit));

        // Act
        $isAllowed = $codeSendLimiter->reserveUserCodeSend(static::ID_USER);

        // Assert
        $this->assertTrue($isAllowed);
    }

    /**
     * @return array<string, array<int|bool>>
     */
    public function provideNumberOfAttemptsAroundTheLimit(): array
    {
        return [
            'below the limit' => [static::CODE_SEND_LIMIT - 1, true],
            'at the limit' => [static::CODE_SEND_LIMIT, true],
            'above the limit' => [static::CODE_SEND_LIMIT + 1, false],
        ];
    }

    /**
     * @return array<string, array<int>>
     */
    public function provideDisabledLimits(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
        ];
    }

    protected function createSecurityBlockerClientMock(int $numberOfAttempts): SecurityBlockerClientInterface
    {
        $securityBlockerClientMock = $this->createMock(SecurityBlockerClientInterface::class);
        $securityBlockerClientMock->expects($this->once())
            ->method('incrementAttemptCount')
            ->willReturn((new SecurityCheckAttemptResponseTransfer())->setNumberOfAttempts($numberOfAttempts));

        return $securityBlockerClientMock;
    }

    protected function createNotCalledSecurityBlockerClientMock(): SecurityBlockerClientInterface
    {
        $securityBlockerClientMock = $this->createMock(SecurityBlockerClientInterface::class);
        $securityBlockerClientMock->expects($this->never())->method('incrementAttemptCount');

        return $securityBlockerClientMock;
    }

    protected function createConfigMock(int $codeSendLimit): MultiFactorAuthConfig
    {
        $configMock = $this->createMock(MultiFactorAuthConfig::class);
        $configMock->method('getCustomerCodeSendLimit')->willReturn($codeSendLimit);
        $configMock->method('getUserCodeSendLimit')->willReturn($codeSendLimit);

        return $configMock;
    }
}
