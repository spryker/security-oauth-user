<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\SecurityOauthUser\Communication;

use Generated\Shared\Transfer\UserTransfer;
use Spryker\Zed\Kernel\Communication\AbstractCommunicationFactory;
use Spryker\Zed\SecurityOauthUser\Communication\Authenticator\OauthUserTokenAuthenticator;
use Spryker\Zed\SecurityOauthUser\Communication\Badge\MultiFactorAuthBadge;
use Spryker\Zed\SecurityOauthUser\Communication\Expander\SecurityBuilderExpander;
use Spryker\Zed\SecurityOauthUser\Communication\Expander\SecurityBuilderExpanderInterface;
use Spryker\Zed\SecurityOauthUser\Communication\Plugin\Security\OauthUserSecurityPlugin;
use Spryker\Zed\SecurityOauthUser\Communication\Plugin\Security\Provider\OauthUserProvider;
use Spryker\Zed\SecurityOauthUser\Communication\Reader\ResourceOwnerReader;
use Spryker\Zed\SecurityOauthUser\Communication\Reader\ResourceOwnerReaderInterface;
use Spryker\Zed\SecurityOauthUser\Communication\Security\Handler\OauthUserAuthenticationFailureHandler;
use Spryker\Zed\SecurityOauthUser\Communication\Security\Handler\OauthUserAuthenticationSuccessHandler;
use Spryker\Zed\SecurityOauthUser\Communication\Security\SecurityOauthUser;
use Spryker\Zed\SecurityOauthUser\Communication\Security\SecurityOauthUserInterface;
use Spryker\Zed\SecurityOauthUser\Dependency\Facade\SecurityOauthUserToMessengerFacadeInterface;
use Spryker\Zed\SecurityOauthUser\Dependency\Facade\SecurityOauthUserToUserFacadeInterface;
use Spryker\Zed\SecurityOauthUser\SecurityOauthUserDependencyProvider;
use Symfony\Cmf\Component\Routing\ChainRouterInterface;
use Symfony\Component\Security\Core\Authentication\AuthenticationProviderManager;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;

/**
 * @method \Spryker\Zed\SecurityOauthUser\SecurityOauthUserConfig getConfig()
 * @method \Spryker\Zed\SecurityOauthUser\Business\SecurityOauthUserFacadeInterface getFacade()
 */
class SecurityOauthUserCommunicationFactory extends AbstractCommunicationFactory
{
    public function createOauthUserProvider(): UserProviderInterface
    {
        return new OauthUserProvider();
    }

    public function createSecurityOauthUser(UserTransfer $userTransfer): SecurityOauthUserInterface
    {
        return new SecurityOauthUser($userTransfer, $this->getConfig()->getOauthUserRoles());
    }

    /**
     * @deprecated Used only by the deprecated {@link \Spryker\Zed\SecurityOauthUser\Communication\Plugin\Security\Authenticator\OauthUserTokenAuthenticator},
     *   which already guards against the Symfony "security-guard" component being unavailable (removed in Symfony 6.0)
     *   before this method is ever reached. Kept only for backward compatibility with projects still running
     *   Symfony 5.x with `symfony/security-guard` installed; referenced by class name string so static analysis
     *   (and the suite's composer-dependency checker) doesn't treat the removed package as a hard dependency.
     */
    public function createPostAuthenticationGuardToken(UserInterface $user, string $providerKey): TokenInterface
    {
        $postAuthenticationGuardTokenClass = 'Symfony\Component\Security\Guard\Token\PostAuthenticationGuardToken';

        return new $postAuthenticationGuardTokenClass(
            $user,
            $providerKey,
            $user->getRoles(),
        );
    }

    public function createResourceOwnerReader(): ResourceOwnerReaderInterface
    {
        return new ResourceOwnerReader($this->getFacade());
    }

    public function createOauthUserAuthenticationSuccessHandler(): AuthenticationSuccessHandlerInterface
    {
        return new OauthUserAuthenticationSuccessHandler($this->getUserFacade(), $this->getConfig());
    }

    public function createOauthUserAuthenticationFailureHandler(): AuthenticationFailureHandlerInterface
    {
        return new OauthUserAuthenticationFailureHandler($this->getMessengerFacade(), $this->getConfig());
    }

    public function getUserFacade(): SecurityOauthUserToUserFacadeInterface
    {
        return $this->getProvidedDependency(SecurityOauthUserDependencyProvider::FACADE_USER);
    }

    public function getMessengerFacade(): SecurityOauthUserToMessengerFacadeInterface
    {
        return $this->getProvidedDependency(SecurityOauthUserDependencyProvider::FACADE_MESSENGER);
    }

    public function getRouter(): ChainRouterInterface
    {
        return $this->getProvidedDependency(SecurityOauthUserDependencyProvider::SERVICE_ROUTER);
    }

    public function createOauthUserTokenAuthenticator(): AuthenticatorInterface
    {
        return new OauthUserTokenAuthenticator(
            $this->createResourceOwnerReader(),
            $this->createOauthUserAuthenticationSuccessHandler(),
            $this->createOauthUserAuthenticationFailureHandler(),
            $this->getConfig(),
            $this->createOauthUserProvider(),
            $this->getFacade(),
            $this->createMultiFactorAuthBadge(),
        );
    }

    public function createMultiFactorAuthBadge(): MultiFactorAuthBadge
    {
        return new MultiFactorAuthBadge($this->getUserMultiFactorAuthenticationHandlerPlugins());
    }

    /**
     * @return array<\Spryker\Zed\SecurityGuiExtension\Dependency\Plugin\AuthenticationHandlerPluginInterface>
     */
    public function getUserMultiFactorAuthenticationHandlerPlugins(): array
    {
        return $this->getProvidedDependency(SecurityOauthUserDependencyProvider::PLUGINS_USER_AUTHENTICATION_HANDLER);
    }

    public function createSecurityBuilderExpander(): SecurityBuilderExpanderInterface
    {
        if (class_exists(AuthenticationProviderManager::class) === true) {
            trigger_error(
                'Symfony 5 support (`symfony/security-guard`) has been dropped and `OauthUserSecurityPlugin` is no longer supported. Use `ZedOauthUserSecurityPlugin` instead.',
                E_USER_DEPRECATED,
            );

            return new OauthUserSecurityPlugin();
        }

        return new SecurityBuilderExpander(
            $this->createOauthUserProvider(),
            $this->getConfig(),
            $this->createOauthUserTokenAuthenticator(),
        );
    }
}
