<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Resource;

/**
 * User authentication, profile and administration endpoints (/api/users).
 */
class UsersResource extends AbstractResource
{
    /** List all users (public). */
    public function list(): array|string|null
    {
        return $this->client->post('/api/users/list');
    }

    /** Log in. Prefer Client::login() which also manages CSRF/session state. */
    public function login(string $handle, string $password): array|string|null
    {
        return $this->client->post('/api/users/login', [
            'handle' => $handle,
            'password' => $password,
        ]);
    }

    public function logout(): array|string|null
    {
        return $this->client->post('/api/users/logout');
    }

    /** Get the current user's profile. */
    public function me(): array|string|null
    {
        return $this->client->get('/api/users/me');
    }

    public function changeAvatar(string $avatar): array|string|null
    {
        return $this->client->post('/api/users/change-avatar', ['avatar' => $avatar]);
    }

    public function changeName(string $name): array|string|null
    {
        return $this->client->post('/api/users/change-name', ['name' => $name]);
    }

    public function changePassword(string $oldPassword, string $newPassword): array|string|null
    {
        return $this->client->post('/api/users/change-password', [
            'old_password' => $oldPassword,
            'new_password' => $newPassword,
        ]);
    }

    public function backup(): array|string|null
    {
        return $this->client->post('/api/users/backup');
    }

    public function resetSettings(): array|string|null
    {
        return $this->client->post('/api/users/reset-settings');
    }

    // ---- admin ----

    public function get(string $handle): array|string|null
    {
        return $this->client->post('/api/users/get', ['handle' => $handle]);
    }

    /**
     * Create a user. Requires an authenticated admin session.
     *
     * The SillyTavern endpoint requires both handle and name; password and
     * admin are optional. An empty password creates a passwordless account.
     *
     * @param string $handle   Login handle (the server slugifies it).
     * @param string $name     Display name (required by the server).
     * @param string $password Optional password; empty string means no password.
     * @param bool   $admin    Whether the new user is an administrator.
     */
    public function create(
        string $handle,
        string $name,
        string $password = '',
        bool $admin = false
    ): array|string|null {
        return $this->client->post('/api/users/create', [
            'handle' => $handle,
            'name' => $name,
            'password' => $password,
            'admin' => $admin,
        ]);
    }

    public function delete(string $handle): array|string|null
    {
        return $this->client->post('/api/users/delete', ['handle' => $handle]);
    }

    public function enable(string $handle): array|string|null
    {
        return $this->client->post('/api/users/enable', ['handle' => $handle]);
    }

    public function disable(string $handle): array|string|null
    {
        return $this->client->post('/api/users/disable', ['handle' => $handle]);
    }

    public function promote(string $handle): array|string|null
    {
        return $this->client->post('/api/users/promote', ['handle' => $handle]);
    }

    public function demote(string $handle): array|string|null
    {
        return $this->client->post('/api/users/demote', ['handle' => $handle]);
    }

    /** Slugify text using the server's rules (body key is "text"). */
    public function slugify(string $text): array|string|null
    {
        return $this->client->post('/api/users/slugify', ['text' => $text]);
    }
}
