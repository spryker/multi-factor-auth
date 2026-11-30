<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Yves\MultiFactorAuth\Plugin\Factors\Email;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\MultiFactorAuthTransfer;
use Spryker\Client\MultiFactorAuth\MultiFactorAuthClient;
use Spryker\Yves\MultiFactorAuth\Plugin\Factors\Email\CustomerEmailMultiFactorAuthPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Yves
 * @group MultiFactorAuth
 * @group Plugin
 * @group Factors
 * @group Email
 * @group CustomerEmailMultiFactorAuthPluginTest
 * Add your own group annotations below this line
 */
class CustomerEmailMultiFactorAuthPluginTest extends Unit
{
    /**
     * The plugin interface returns void, so the controller reads the Zed result from the transfer it passed in.
     * The given transfer starts with the opposite value, so the test fails when the plugin does not copy the Zed result.
     *
     * @dataProvider provideCodeSendLimitResults
     */
    public function testSendCodeCopiesTheCodeSendLimitResultOfZedToTheGivenTransfer(bool $isCodeSendLimitReached): void
    {
        // Arrange
        $multiFactorAuthTransfer = (new MultiFactorAuthTransfer())->setCustomer(new CustomerTransfer())->setIsCodeSendLimitReached(!$isCodeSendLimitReached);
        $plugin = $this->createPluginWithZedResponse((new MultiFactorAuthTransfer())->setIsCodeSendLimitReached($isCodeSendLimitReached));

        // Act
        $plugin->sendCode($multiFactorAuthTransfer);

        // Assert
        $this->assertSame($isCodeSendLimitReached, $multiFactorAuthTransfer->getIsCodeSendLimitReached());
    }

    /**
     * @return array<string, array<bool>>
     */
    public function provideCodeSendLimitResults(): array
    {
        return [
            'limit reached' => [true],
            'limit not reached' => [false],
        ];
    }

    protected function createPluginWithZedResponse(MultiFactorAuthTransfer $zedResponseMultiFactorAuthTransfer): CustomerEmailMultiFactorAuthPlugin
    {
        $multiFactorAuthClientMock = $this->createMock(MultiFactorAuthClient::class);
        $multiFactorAuthClientMock->method('sendCustomerCode')->willReturn($zedResponseMultiFactorAuthTransfer);

        $plugin = new CustomerEmailMultiFactorAuthPlugin();
        $plugin->setClient($multiFactorAuthClientMock);

        return $plugin;
    }
}
