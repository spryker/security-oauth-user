<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\SecurityOauthUser\Business\Resolver;

use Generated\Shared\Transfer\OauthUserResolveRequestTransfer;
use Generated\Shared\Transfer\OauthUserResolveResponseTransfer;
use Generated\Shared\Transfer\OauthUserRestrictionRequestTransfer;
use Spryker\Zed\SecurityOauthUser\Business\Checker\OauthUserRestrictionCheckerInterface;

class OauthUserResourceOwnerResolver implements OauthUserResourceOwnerResolverInterface
{
    public function __construct(
        protected OauthUserResolverInterface $oauthUserResolver,
        protected OauthUserRestrictionCheckerInterface $oauthUserRestrictionChecker,
    ) {
    }

    public function resolveUser(OauthUserResolveRequestTransfer $oauthUserResolveRequestTransfer): OauthUserResolveResponseTransfer
    {
        $userTransfer = $this->oauthUserResolver->resolveOauthUserByResourceOwner($oauthUserResolveRequestTransfer->getResourceOwnerOrFail());

        if ($userTransfer === null) {
            return (new OauthUserResolveResponseTransfer())->setIsSuccessful(false);
        }

        $oauthUserRestrictionResponseTransfer = $this->oauthUserRestrictionChecker->isOauthUserRestricted(
            (new OauthUserRestrictionRequestTransfer())->setUser($userTransfer),
        );

        if ($oauthUserRestrictionResponseTransfer->getIsRestricted()) {
            return (new OauthUserResolveResponseTransfer())
                ->setIsSuccessful(false)
                ->setIsRestricted(true)
                ->setMessages($oauthUserRestrictionResponseTransfer->getMessages());
        }

        return (new OauthUserResolveResponseTransfer())
            ->setIsSuccessful(true)
            ->setUser($userTransfer);
    }
}
