<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\SecurityOauthUser\Business\Plugin\OauthUserConnector;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\MessageTransfer;
use Generated\Shared\Transfer\OauthUserResolveRequestTransfer;
use Generated\Shared\Transfer\OauthUserRestrictionRequestTransfer;
use Generated\Shared\Transfer\OauthUserRestrictionResponseTransfer;
use Generated\Shared\Transfer\ResourceOwnerTransfer;
use Generated\Shared\Transfer\UserCriteriaTransfer;
use Generated\Shared\Transfer\UserTransfer;
use Spryker\Zed\SecurityOauthUser\Business\SecurityOauthUserBusinessFactory;
use Spryker\Zed\SecurityOauthUser\Communication\Plugin\OauthUserConnector\OauthUserResourceOwnerResolverPlugin;
use Spryker\Zed\SecurityOauthUser\SecurityOauthUserConfig;
use Spryker\Zed\SecurityOauthUser\SecurityOauthUserDependencyProvider;
use Spryker\Zed\SecurityOauthUserExtension\Dependency\Plugin\OauthUserAuthenticationStrategyPluginInterface;
use Spryker\Zed\SecurityOauthUserExtension\Dependency\Plugin\OauthUserRestrictionPluginInterface;
use SprykerTest\Zed\SecurityOauthUser\SecurityOauthUserBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group SecurityOauthUser
 * @group Business
 * @group Plugin
 * @group OauthUserConnector
 * @group OauthUserResourceOwnerResolverPluginTest
 * Add your own group annotations below this line
 */
class OauthUserResourceOwnerResolverPluginTest extends Unit
{
    protected const string TEST_PROVIDER = 'sso_backend_api_keycloak';

    protected const string TEST_EXTERNAL_ID = 'keycloak-user-1';

    protected const string RESTRICTION_MESSAGE = 'The user may not sign in from this identity provider.';

    protected SecurityOauthUserBusinessTester $tester;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->setDependency(SecurityOauthUserDependencyProvider::PLUGINS_OAUTH_USER_AUTHENTICATION_STRATEGY, []);
        $this->tester->setDependency(SecurityOauthUserDependencyProvider::PLUGINS_OAUTH_USER_POST_RESOLVE, []);
        $this->tester->setDependency(SecurityOauthUserDependencyProvider::PLUGINS_OAUTH_USER_RESTRICTION, []);
    }

    public function testWhenCheckingApplicabilityThenEveryResourceOwnerIsServed(): void
    {
        // Act
        $isApplicable = (new OauthUserResourceOwnerResolverPlugin())->isApplicable($this->createRequestTransfer('someone@example.com'));

        // Assert
        $this->assertTrue($isApplicable);
    }

    public function testGivenAUserOfTheIdentityLinkWhenResolvingThenTheLinkedUserIsReturned(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser();
        $this->tester->setDependency(SecurityOauthUserDependencyProvider::PLUGINS_OAUTH_USER_AUTHENTICATION_STRATEGY, [
            $this->createStrategyPlugin($userTransfer),
        ]);

        // Act
        $oauthUserResolveResponseTransfer = $this->createPlugin(SecurityOauthUserConfig::AUTHENTICATION_STRATEGY_ACCEPT_ONLY_EXISTING_USERS)
            ->resolveUser($this->createRequestTransfer('another-address@example.com'));

        // Assert
        $this->assertTrue($oauthUserResolveResponseTransfer->getIsSuccessful());
        $this->assertSame($userTransfer->getIdUser(), $oauthUserResolveResponseTransfer->getUserOrFail()->getIdUser());
    }

    public function testGivenAnExistingUserEmailWhenResolvingThenTheUserIsReturned(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser();

        // Act
        $oauthUserResolveResponseTransfer = $this->createPlugin(SecurityOauthUserConfig::AUTHENTICATION_STRATEGY_ACCEPT_ONLY_EXISTING_USERS)
            ->resolveUser($this->createRequestTransfer($userTransfer->getUsernameOrFail()));

        // Assert
        $this->assertTrue($oauthUserResolveResponseTransfer->getIsSuccessful());
        $this->assertSame($userTransfer->getIdUser(), $oauthUserResolveResponseTransfer->getUserOrFail()->getIdUser());
    }

    public function testGivenAnUnknownEmailAndAcceptOnlyExistingUsersWhenResolvingThenNoUserIsResolvedOrCreated(): void
    {
        // Arrange
        $email = sprintf('sso-unknown-%s@example.com', uniqid());

        // Act
        $oauthUserResolveResponseTransfer = $this->createPlugin(SecurityOauthUserConfig::AUTHENTICATION_STRATEGY_ACCEPT_ONLY_EXISTING_USERS)
            ->resolveUser($this->createRequestTransfer($email));

        // Assert
        $this->assertFalse($oauthUserResolveResponseTransfer->getIsSuccessful());
        $this->assertNull($oauthUserResolveResponseTransfer->getUser());
        $this->assertNotTrue($oauthUserResolveResponseTransfer->getIsRestricted());
        $this->assertNull($this->tester->getUserFacade()->findUser((new UserCriteriaTransfer())->setEmail($email)));
    }

    public function testGivenAnUnknownEmailAndCreateOnFirstLoginWhenResolvingThenAnActiveUserIsCreated(): void
    {
        // Arrange
        $email = sprintf('sso-new-%s@example.com', uniqid());

        // Act
        $oauthUserResolveResponseTransfer = $this->createPlugin(SecurityOauthUserConfig::AUTHENTICATION_STRATEGY_CREATE_USER_ON_FIRST_LOGIN)
            ->resolveUser($this->createRequestTransfer($email));

        // Assert
        $this->assertTrue($oauthUserResolveResponseTransfer->getIsSuccessful());
        $this->assertSame($email, $oauthUserResolveResponseTransfer->getUserOrFail()->getUsername());
        $this->assertNotNull($this->tester->getUserFacade()->findUser((new UserCriteriaTransfer())->setEmail($email)));
    }

    public function testGivenAResourceOwnerWithoutEmailWhenResolvingThenNoUserIsResolved(): void
    {
        // Act
        $oauthUserResolveResponseTransfer = $this->createPlugin(SecurityOauthUserConfig::AUTHENTICATION_STRATEGY_CREATE_USER_ON_FIRST_LOGIN)
            ->resolveUser($this->createRequestTransfer(null));

        // Assert
        $this->assertFalse($oauthUserResolveResponseTransfer->getIsSuccessful());
        $this->assertNull($oauthUserResolveResponseTransfer->getUser());
    }

    public function testGivenARestrictedUserWhenResolvingThenTheRestrictionAndItsMessagesAreReturnedWithoutUser(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser();
        $this->tester->setOauthUserRestrictionPlugin($this->createRestrictionPlugin());

        // Act
        $oauthUserResolveResponseTransfer = $this->createPlugin(SecurityOauthUserConfig::AUTHENTICATION_STRATEGY_ACCEPT_ONLY_EXISTING_USERS)
            ->resolveUser($this->createRequestTransfer($userTransfer->getUsernameOrFail()));

        // Assert
        $this->assertFalse($oauthUserResolveResponseTransfer->getIsSuccessful());
        $this->assertTrue($oauthUserResolveResponseTransfer->getIsRestricted());
        $this->assertNull($oauthUserResolveResponseTransfer->getUser());
        $this->assertSame(static::RESTRICTION_MESSAGE, $oauthUserResolveResponseTransfer->getMessages()->offsetGet(0)->getValue());
    }

    protected function createPlugin(string $authenticationStrategy): OauthUserResourceOwnerResolverPlugin
    {
        $securityOauthUserConfig = $this->tester->mockConfigMethod('getAuthenticationStrategy', fn (): string => $authenticationStrategy);

        $oauthUserResourceOwnerResolverPlugin = new OauthUserResourceOwnerResolverPlugin();
        $oauthUserResourceOwnerResolverPlugin->setBusinessFactory((new SecurityOauthUserBusinessFactory())->setConfig($securityOauthUserConfig));

        return $oauthUserResourceOwnerResolverPlugin;
    }

    protected function createRequestTransfer(?string $email): OauthUserResolveRequestTransfer
    {
        return (new OauthUserResolveRequestTransfer())->setResourceOwner(
            (new ResourceOwnerTransfer())
                ->setEmail($email)
                ->setProvider(static::TEST_PROVIDER)
                ->setId(static::TEST_EXTERNAL_ID),
        );
    }

    protected function createStrategyPlugin(UserTransfer $userTransfer): OauthUserAuthenticationStrategyPluginInterface
    {
        $oauthUserAuthenticationStrategyPluginMock = $this->createMock(OauthUserAuthenticationStrategyPluginInterface::class);
        $oauthUserAuthenticationStrategyPluginMock->method('isApplicable')->willReturn(true);
        $oauthUserAuthenticationStrategyPluginMock->method('resolveOauthUser')->willReturn($userTransfer);

        return $oauthUserAuthenticationStrategyPluginMock;
    }

    protected function createRestrictionPlugin(): OauthUserRestrictionPluginInterface
    {
        $oauthUserRestrictionPluginMock = $this->createMock(OauthUserRestrictionPluginInterface::class);
        $oauthUserRestrictionPluginMock->method('isRestricted')->willReturnCallback(
            static fn (OauthUserRestrictionRequestTransfer $oauthUserRestrictionRequestTransfer): OauthUserRestrictionResponseTransfer => (new OauthUserRestrictionResponseTransfer())
                ->setIsRestricted(true)
                ->addMessage((new MessageTransfer())->setValue(static::RESTRICTION_MESSAGE)),
        );

        return $oauthUserRestrictionPluginMock;
    }
}
