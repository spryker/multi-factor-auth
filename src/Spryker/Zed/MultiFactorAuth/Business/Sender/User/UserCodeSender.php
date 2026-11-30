<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\MultiFactorAuth\Business\Sender\User;

use Generated\Shared\Transfer\MultiFactorAuthTransfer;
use Spryker\Zed\MultiFactorAuth\Business\Generator\CodeGeneratorInterface;
use Spryker\Zed\MultiFactorAuth\Business\Limiter\CodeSendLimiterInterface;
use Spryker\Zed\MultiFactorAuth\Business\Sender\CodeSenderInterface;
use Spryker\Zed\MultiFactorAuth\Persistence\MultiFactorAuthEntityManagerInterface;

class UserCodeSender implements CodeSenderInterface
{
    /**
     * @param array<\Spryker\Shared\MultiFactorAuthExtension\Dependency\Plugin\SendStrategyPluginInterface> $sendStrategies
     */
    public function __construct(
        protected MultiFactorAuthEntityManagerInterface $entityManager,
        protected CodeGeneratorInterface $codeGenerator,
        protected array $sendStrategies,
        protected CodeSendLimiterInterface $codeSendLimiter
    ) {
    }

    public function sendCode(MultiFactorAuthTransfer $multiFactorAuthTransfer): MultiFactorAuthTransfer
    {
        if (!$this->codeSendLimiter->reserveUserCodeSend($multiFactorAuthTransfer->getUserOrFail()->getIdUserOrFail())) {
            return $multiFactorAuthTransfer->setIsCodeSendLimitReached(true);
        }

        $multiFactorAuthTransfer->setIsCodeSendLimitReached(false);

        $multiFactorAuthTransfer = $this->codeGenerator->generateCode($multiFactorAuthTransfer);

        $this->entityManager->saveUserCode($multiFactorAuthTransfer);

        foreach ($this->sendStrategies as $sendStrategy) {
            if ($sendStrategy->isApplicable($multiFactorAuthTransfer)) {
                return $sendStrategy->send($multiFactorAuthTransfer);
            }
        }

        return $multiFactorAuthTransfer;
    }
}
