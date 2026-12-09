<?php

declare(strict_types=1);

/*
 * @copyright  © 2019 Dxvn, Inc.
 *
 * @author     Tran Ngoc Duc <ductn@diepxuan.com>
 * @author     Tran Ngoc Duc <caothu91@gmail.com>
 *
 * @lastupdate 2025-04-01 13:08:44
 */

namespace Diepxuan\Autologin\Model;

use Magento\Backend\Helper\Data;
use Magento\Backend\Model\Auth\StorageInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\State;
use Magento\Framework\Data\Collection\ModelFactory;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\Plugin\AuthenticationException as PluginAuthenticationException;
use Magento\Framework\Phrase;
use Magento\User\Model\User;
use Psr\Log\LoggerInterface;

/**
 * Backend Auth model.
 *
 * @see   \Magento\Backend\Model\Auth
 */
class Auth
{
    const ENABLE      = 'diepxuan_autologin/autologin/enable';
    const USERNAME    = 'diepxuan_autologin/autologin/username';
    const ALLOWED_IPS = 'diepxuan_autologin/autologin/allowed_ips';

    /**
     * @var Context
     */
    protected $_context;

    /**
     * @var LoggerInterface
     */
    protected $_logger;

    /**
     * @var Http
     */
    protected $_request;

    /**
     * Core event manager proxy.
     *
     * @var ManagerInterface
     */
    protected $_eventManager;

    /**
     * Backend data.
     *
     * @var Data
     */
    protected $_backendData;

    /**
     * @var \Magento\Backend\Model\Auth
     */
    protected $_auth;

    /**
     * @var StorageInterface
     */
    protected $_authStorage;

    /**
     * @var \Magento\Backend\Model\Auth\Credential\StorageInterface
     */
    protected $_credentialStorage;

    /**
     * @var ScopeConfigInterface
     */
    protected $_coreConfig;

    /**
     * @var ModelFactory
     */
    protected $_modelFactory;

    /**
     * @var State
     */
    protected $_appState;

    public function __construct(
        Context $context,
        State $appState
    ) {
        $this->_context      = $context;
        $this->_appState     = $appState;
        $this->_logger       = $context->getLogger();
        $this->_request      = $context->getRequest();
        $this->_eventManager = $context->getEventManager();
        $this->_backendData  = $context->getBackendData();
        $this->_auth         = $context->getAuth();
        $this->_authStorage  = $context->getAuthStorage();
        $this->_coreConfig   = $context->getCoreConfig();
        $this->_modelFactory = $context->getModelFactory();
    }

    /**
     * Check if current user is logged in.
     *
     * @return bool
     */
    public function isLoggedIn()
    {
        try {
            $this->_autoAuthentication();
        } catch (LocalizedException $e) {
            return $this->getAuthStorage()->isLoggedIn();
        }

        return $this->getAuthStorage()->isLoggedIn();
    }

    /**
     * Perform login process.
     *
     * @throws AuthenticationException
     */
    public function autoAuthentication(): void
    {
        try {
            $this->_initCredentialStorage();
            $user = $this->getCredentialStorage();
            $user->loadByUsername($this->getAdminUserName());

            if (!$user->getId()
                || '1' != $user->getIsActive()
                || !$user->hasAssigned2Role($user->getId())
            ) {
                self::throwException(__('You did not sign in correctly or your account is temporarily disabled.'));
            }

            $this->getAuthStorage()->setUser($user);
            $this->getAuthStorage()->processLogin();

            $this->_eventManager->dispatch(
                'backend_auth_user_login_success',
                ['user' => $user]
            );
        } catch (PluginAuthenticationException $e) {
            $this->_eventManager->dispatch(
                'backend_auth_user_login_failed',
                ['user_name' => $this->getAdminUserName(), 'exception' => $e]
            );

            throw $e;
        } catch (LocalizedException $e) {
            $this->_eventManager->dispatch(
                'backend_auth_user_login_failed',
                ['user_name' => $this->getAdminUserName(), 'exception' => $e]
            );
            self::throwException(
                __($e->getMessage() ?: 'You did not sign in correctly or your account is temporarily disabled.')
            );
        }
    }

    /**
     * @return bool
     */
    public function isEnable()
    {
        return $this->_isEnable();
    }

    /**
     * @return string
     *
     * @throws \Exception
     */
    public function getAdminUserName()
    {
        $username = $this->_coreConfig->getValue(self::USERNAME);

        if (empty($username)) {
            self::throwException(__('Autologin/Authentication | Your admin username was not found!'));
        }

        return $username;
    }

    /**
     * Perform logout process.
     */
    public function logout(): void
    {
        $this->getAuthStorage()->processLogout();
    }

    /**
     * Throws specific Backend Authentication \Exception.
     *
     * @throws AuthenticationException
     *
     * @static
     */
    public static function throwException(?Phrase $msg = null): void
    {
        if (null === $msg) {
            $msg = __('Authentication error occurred.');
        }

        throw new AuthenticationException($msg);
    }

    /**
     * @return \Magento\Backend\Model\Auth
     *
     * @codeCoverageIgnore
     */
    public function getAuth()
    {
        return $this->_auth;
    }

    /**
     * Return auth storage.
     * If auth storage was not defined outside - returns default object of auth storage.
     *
     * @return StorageInterface
     *
     * @codeCoverageIgnore
     */
    public function getAuthStorage()
    {
        return $this->_authStorage;
    }

    /**
     * Return current (successfully authenticated) user,
     * an instance of \Magento\Backend\Model\Auth\Credential\StorageInterface.
     *
     * @return \Magento\Backend\Model\Auth\Credential\StorageInterface
     */
    public function getUser()
    {
        return $this->getAuthStorage()->getUser();
    }

    /**
     * Return credential storage object.
     *
     * @return null|\Magento\Backend\Model\Auth\Credential\StorageInterface
     *
     * @codeCoverageIgnore
     */
    public function getCredentialStorage()
    {
        return $this->_credentialStorage;
    }

    /**
     * @return LoggerInterface
     */
    public function getLogger()
    {
        return $this->_logger;
    }

    /**
     * Initialize credential storage from configuration.
     */
    protected function _initCredentialStorage(): void
    {
        $this->_credentialStorage = $this->_modelFactory->create(
            User::class
        );
    }

    protected function _autoAuthentication()
    {
        if (!$this->isEnable()) {
            return;
        }

        return $this->autoAuthentication();
    }

    /**
     * @return bool
     */
    protected function _isEnable()
    {
        if ($this->getAuthStorage()->isLoggedIn()) {
            return false;
        }

        if (!$this->_coreConfig->isSetFlag(self::ENABLE)) {
            return false;
        }

        if (State::MODE_DEVELOPER !== $this->_appState->getMode()) {
            $this->_logger->warning('Autologin skipped: Magento is not running in developer mode.');

            return false;
        }

        if ('' === trim((string) $this->_coreConfig->getValue(self::USERNAME))) {
            return false;
        }

        return $this->_isClientIpAllowed();
    }

    /**
     * Check whether the current client IP is on the configured allow list.
     */
    protected function _isClientIpAllowed(): bool
    {
        $allowed = preg_split(
            '/[\s,]+/',
            trim((string) $this->_coreConfig->getValue(self::ALLOWED_IPS)),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        if (empty($allowed)) {
            $this->_logger->warning('Autologin skipped: no allowed client IPs configured.');

            return false;
        }

        return in_array((string) $this->_request->getClientIp(), $allowed, true);
    }
}
