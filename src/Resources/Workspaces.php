<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Resources;

use ScreenshotFreeAPI\HttpClient;

/**
 * Team workspace endpoints.
 *
 * All methods require a management JWT.
 */
class Workspaces
{
    public function __construct(private HttpClient $http) {}

    /**
     * Create a new workspace.
     *
     * @param  string $jwt
     * @param  array  $options  e.g. ['name' => 'My Team', 'description' => '...']
     * @return array
     */
    public function create(string $jwt, array $options): array
    {
        return $this->http->request(
            'POST',
            '/workspaces',
            $options,
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * List all workspaces the authenticated user belongs to.
     *
     * @param  string $jwt
     * @return array[]
     */
    public function list(string $jwt): array
    {
        return $this->http->request(
            'GET',
            '/workspaces',
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * Retrieve workspace details and member list.
     *
     * @param  string $jwt
     * @param  string $workspaceId
     * @return array
     */
    public function get(string $jwt, string $workspaceId): array
    {
        return $this->http->request(
            'GET',
            '/workspaces/' . rawurlencode($workspaceId),
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * Invite a member to a workspace by email address.
     *
     * @param  string $jwt
     * @param  string $workspaceId
     * @param  string $email
     * @param  string $role         e.g. 'member' or 'admin'
     * @return array
     */
    public function invite(string $jwt, string $workspaceId, string $email, string $role = 'member'): array
    {
        return $this->http->request(
            'POST',
            '/workspaces/' . rawurlencode($workspaceId) . '/invite',
            ['email' => $email, 'role' => $role],
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * Remove a member from a workspace.
     *
     * @param  string $jwt
     * @param  string $workspaceId
     * @param  string $userId
     * @return array
     */
    public function removeMember(string $jwt, string $workspaceId, string $userId): array
    {
        return $this->http->request(
            'DELETE',
            '/workspaces/' . rawurlencode($workspaceId) . '/members/' . rawurlencode($userId),
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * Update a member's role within a workspace.
     *
     * @param  string $jwt
     * @param  string $workspaceId
     * @param  string $userId
     * @param  string $role         New role, e.g. 'admin' or 'member'.
     * @return array
     */
    public function updateMemberRole(string $jwt, string $workspaceId, string $userId, string $role): array
    {
        return $this->http->request(
            'PATCH',
            '/workspaces/' . rawurlencode($workspaceId) . '/members/' . rawurlencode($userId),
            ['role' => $role],
            authHeader: 'Bearer ' . $jwt
        );
    }
}
