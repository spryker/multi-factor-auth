<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\MultiFactorAuth\Business\Limiter;

interface CodeSendLimiterInterface
{
    public function reserveCustomerCodeSend(int $idCustomer): bool;

    public function reserveUserCodeSend(int $idUser): bool;
}
