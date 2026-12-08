<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\SecurityOauthUser\Communication\Plugin\OauthUserConnector;

use Generated\Shared\Transfer\OauthUserResolveRequestTransfer;
use Generated\Shared\Transfer\OauthUserResolveResponseTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\OauthUserConnectorExtension\Dependency\Plugin\OauthUserResourceOwnerResolverPluginInterface;

/**
 * Resolves the Back Office user of a resource owner for the `identity_provider` grant of the Backend API,
 * with the same strategy, post-resolve and restriction plugins as the Back Office sign-in.
 *
 * @method \Spryker\Zed\SecurityOauthUser\Business\SecurityOauthUserBusinessFactory getBusinessFactory()
 * @method \Spryker\Zed\SecurityOauthUser\SecurityOauthUserConfig getConfig()
 * @method \Spryker\Zed\SecurityOauthUser\Business\SecurityOauthUserFacadeInterface getFacade()
 */
class OauthUserResourceOwnerResolverPlugin extends AbstractPlugin implements OauthUserResourceOwnerResolverPluginInterface
{
    /**
     * {@inheritDoc}
     * - Returns true for every resource owner. Register it after the plugins that serve one provider only.
     *
     * @api
     */
    public function isApplicable(OauthUserResolveRequestTransfer $oauthUserResolveRequestTransfer): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     * - Executes {@link \Spryker\Zed\SecurityOauthUserExtension\Dependency\Plugin\OauthUserAuthenticationStrategyPluginInterface} plugin stack until an applicable plugin returns a user.
     * - When no plugin returns a user, resolves the user by the email of the resource owner with the configured strategy
     *   (`SecurityOauthUserConfig::getAuthenticationStrategy()`).
     * - Executes {@link \Spryker\Zed\SecurityOauthUserExtension\Dependency\Plugin\OauthUserPostResolvePluginInterface} plugin stack for the resolved user.
     * - Executes {@link \Spryker\Zed\SecurityOauthUserExtension\Dependency\Plugin\OauthUserRestrictionPluginInterface} plugin stack to check whether the user may sign in.
     * - Does not check the status of the user.
     *
     * @api
     */
    public function resolveUser(OauthUserResolveRequestTransfer $oauthUserResolveRequestTransfer): OauthUserResolveResponseTransfer
    {
        return $this->getBusinessFactory()
            ->createOauthUserResourceOwnerResolver()
            ->resolveUser($oauthUserResolveRequestTransfer);
    }
}
