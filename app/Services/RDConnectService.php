<?php
// app/services/RDConnectService.php

namespace App\Services;

use Exception;

class RDConnectService {
    private $baseUrl;
    private $adminUser;
    private $adminPass;
    private $config;
    private $dataSource = 'mysql'; // Default source for Guacamole database provider
    private $adminToken = null;

    public function __construct(?array $config = null) {
        if ($config === null) {
            $config = require dirname(__DIR__, 2) . '/config/rdconnect.php';
        }
        $this->config = $config;
        $this->baseUrl = rtrim($config['api_base_url'], '/');
        $this->adminUser = $config['api_username'];
        $this->adminPass = $config['api_password'];
    }

    /**
     * Send HTTP Request to RDConnect API.
     */
    private function request(string $method, string $path, array $data = [], array $headers = []): array {
        $url = $this->baseUrl . $path;
        $ch = curl_init();

        $defaultHeaders = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        if ($this->adminToken) {
            $defaultHeaders[] = 'Guacamole-Token: ' . $this->adminToken;
        }

        $allHeaders = array_merge($defaultHeaders, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $allHeaders);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $this->applyTlsOptions($ch);

        $method = strtoupper($method);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        } elseif ($method === 'PATCH') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception("Guacamole API connection failed: " . $error);
        }

        $decoded = json_decode($response, true) ?: [];

        return [
            'code' => $httpCode,
            'body' => $decoded
        ];
    }

    /**
     * Authenticate admin account and store token.
     */
    public function loginAdmin(): string {
        if ($this->adminToken !== null) {
            return $this->adminToken;
        }

        $url = $this->baseUrl . '/api/tokens';
        $ch = curl_init();
        
        $postData = http_build_query([
            'username' => $this->adminUser,
            'password' => $this->adminPass
        ]);

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $this->applyTlsOptions($ch);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception("Guacamole admin login failed: " . $error);
        }

        $decoded = json_decode($response, true);
        if ($httpCode !== 200 || !isset($decoded['authToken'])) {
            $msg = $decoded['message'] ?? 'Invalid admin credentials or endpoint.';
            throw new Exception("Guacamole authentication failed: " . $msg);
        }

        $this->adminToken = $decoded['authToken'];
        $this->dataSource = $decoded['dataSource'] ?? 'mysql';
        return $this->adminToken;
    }

    /**
     * Build a Guacamole connection payload from a local connection row plus protocol defaults.
     */
    private function buildConnectionBody(array $connectionData): array {
        $protocol = $connectionData['protocol'];
        $defaults = [];
        if (isset($this->config['defaults'][$protocol]) && is_array($this->config['defaults'][$protocol])) {
            $defaults = $this->config['defaults'][$protocol];
        }

        $parameters = [];
        foreach ($defaults as $key => $value) {
            if ($key === 'resize-method' && ($value === '' || $value === null)) {
                continue;
            }
            $parameters[$key] = $value;
        }

        $parameters['hostname'] = $connectionData['host'];
        $parameters['port'] = (string)$connectionData['port'];

        if (!empty($connectionData['username'])) {
            $parameters['username'] = $connectionData['username'];
        }
        if (!empty($connectionData['password_decrypted'])) {
            $parameters['password'] = $connectionData['password_decrypted'];
        }

        if ($protocol === 'rdp') {
            if (!isset($parameters['ignore-cert'])) {
                $parameters['ignore-cert'] = 'true';
            }
            if (!isset($parameters['security'])) {
                $parameters['security'] = 'any';
            }
            $driveOn = isset($parameters['enable-drive']) && in_array((string)$parameters['enable-drive'], ['true', '1'], true);
            if (!$driveOn) {
                $parameters['enable-drive'] = 'false';
                unset($parameters['drive-path'], $parameters['create-drive-path']);
            }
        } else {
            unset(
                $parameters['ignore-cert'],
                $parameters['security'],
                $parameters['enable-drive'],
                $parameters['drive-path'],
                $parameters['create-drive-path'],
                $parameters['enable-wallpaper'],
                $parameters['enable-theming'],
                $parameters['enable-font-smoothing'],
                $parameters['enable-full-window-drag'],
                $parameters['enable-desktop-composition'],
                $parameters['enable-menu-animations'],
                $parameters['force-lossless'],
                $parameters['disable-bitmap-caching'],
                $parameters['disable-offscreen-caching'],
                $parameters['disable-glyph-caching'],
                $parameters['resize-method']
            );
        }

        if (!empty($connectionData['sftp_enable'])) {
            $parameters['enable-sftp'] = 'true';
            if (!empty($connectionData['sftp_host'])) {
                $parameters['sftp-hostname'] = $connectionData['sftp_host'];
            }
            if (!empty($connectionData['sftp_port'])) {
                $parameters['sftp-port'] = (string)$connectionData['sftp_port'];
            }
            if (!empty($connectionData['sftp_username'])) {
                $parameters['sftp-username'] = $connectionData['sftp_username'];
            }
            if (!empty($connectionData['sftp_password_decrypted'])) {
                $parameters['sftp-password'] = $connectionData['sftp_password_decrypted'];
            }
            if (!empty($connectionData['sftp_directory'])) {
                $parameters['sftp-directory'] = $connectionData['sftp_directory'];
            }
        } else {
            $parameters['enable-sftp'] = 'false';
            unset(
                $parameters['sftp-hostname'],
                $parameters['sftp-port'],
                $parameters['sftp-username'],
                $parameters['sftp-password'],
                $parameters['sftp-directory']
            );
        }

        foreach ($parameters as $k => $v) {
            if ($k === 'resize-method' && ($v === '' || $v === null)) {
                unset($parameters[$k]);
                continue;
            }
            if (is_bool($v)) {
                $parameters[$k] = $v ? 'true' : 'false';
            } else {
                $parameters[$k] = (string)$v;
            }
        }

        $maxConns = !empty($connectionData['allow_sharing']) ? '5' : '1';
        return [
            'parentIdentifier' => 'ROOT',
            'name' => $connectionData['name'],
            'protocol' => $protocol,
            'parameters' => $parameters,
            'attributes' => [
                'max-connections' => $maxConns,
                'max-connections-per-user' => $maxConns
            ]
        ];
    }

    /**
     * Create connection in Guacamole and return its identifier.
     */
    public function createConnection(array $connectionData): string {
        $this->loginAdmin();
        $body = $this->buildConnectionBody($connectionData);
        $res = $this->request('POST', "/api/session/data/{$this->dataSource}/connections", $body);

        if ($res['code'] !== 200 || !isset($res['body']['identifier'])) {
            throw new Exception("Failed to create connection in Guacamole: " . ($res['body']['message'] ?? 'Unknown Error'));
        }

        return $res['body']['identifier'];
    }

    /**
     * Fetch stored Guacamole connection parameters (includes secrets when using an admin token).
     */
    public function getConnectionParameters(string $rdcConnectionId): array {
        $this->loginAdmin();
        $res = $this->request('GET', "/api/session/data/{$this->dataSource}/connections/{$rdcConnectionId}/parameters");
        if ($res['code'] !== 200 || !is_array($res['body'])) {
            return [];
        }
        return $res['body'];
    }

    /**
     * Fetch Guacamole connection metadata.
     */
    public function getConnection(string $rdcConnectionId): array {
        $this->loginAdmin();
        $res = $this->request('GET', "/api/session/data/{$this->dataSource}/connections/{$rdcConnectionId}");
        if ($res['code'] !== 200 || !is_array($res['body'])) {
            return [];
        }
        return $res['body'];
    }

    /**
     * Update connection in Guacamole.
     */
    public function updateConnection(string $rdcConnectionId, array $connectionData) {
        $this->loginAdmin();
        $body = $this->buildConnectionBody($connectionData);
        $body['identifier'] = $rdcConnectionId;

        $existingMeta = $this->getConnection($rdcConnectionId);
        if (!empty($existingMeta['parentIdentifier'])) {
            $body['parentIdentifier'] = $existingMeta['parentIdentifier'];
        }
        if (!empty($existingMeta['attributes']) && is_array($existingMeta['attributes'])) {
            $body['attributes'] = array_merge($existingMeta['attributes'], $body['attributes']);
        }

        $existingParams = $this->getConnectionParameters($rdcConnectionId);
        foreach (['password', 'sftp-password'] as $secret) {
            if (empty($body['parameters'][$secret]) && !empty($existingParams[$secret])) {
                $body['parameters'][$secret] = $existingParams[$secret];
            }
        }

        $res = $this->request('PUT', "/api/session/data/{$this->dataSource}/connections/{$rdcConnectionId}", $body);

        if ($res['code'] !== 204 && $res['code'] !== 200) {
            throw new Exception("Failed to update connection in Guacamole: " . ($res['body']['message'] ?? 'Unknown Error'));
        }
    }

    /**
     * Delete connection in RDConnect.
     */
    public function deleteConnection(string $rdcConnectionId) {
        $this->loginAdmin();
        $res = $this->request('DELETE', "/api/session/data/{$this->dataSource}/connections/{$rdcConnectionId}");

        if ($res['code'] !== 204 && $res['code'] !== 200) {
            throw new Exception("Failed to delete connection from Guacamole: " . ($res['body']['message'] ?? 'Unknown Error'));
        }
    }

    /**
     * Create or retrieve a user in RDConnect.
     */
    public function createOrUpdateUser(string $username, string $password) {
        $this->loginAdmin();

        // Check if user exists first by trying to get user
        $res = $this->request('GET', "/api/session/data/{$this->dataSource}/users/{$username}");
        
        $body = [
            'username' => $username,
            'password' => $password,
            'attributes' => (object)[]
        ];

        if ($res['code'] === 200) {
            // Update password
            $updateRes = $this->request('PUT', "/api/session/data/{$this->dataSource}/users/{$username}", $body);
            if ($updateRes['code'] !== 204 && $updateRes['code'] !== 200) {
                throw new Exception("Failed to update Guacamole user: " . ($updateRes['body']['message'] ?? 'Unknown Error'));
            }
        } else {
            // Create user
            $createRes = $this->request('POST', "/api/session/data/{$this->dataSource}/users", $body);
            if ($createRes['code'] !== 200 && $createRes['code'] !== 204) {
                throw new Exception("Failed to create Guacamole user: " . ($createRes['body']['message'] ?? 'Unknown Error'));
            }
        }
    }

    /**
     * Grant a user READ access to a connection in RDConnect.
     */
    public function grantConnectionPermission(string $username, string $rdcConnectionId) {
        $this->loginAdmin();

        $patch = [
            [
                'op' => 'add',
                'path' => "/connectionPermissions/{$rdcConnectionId}",
                'value' => 'READ'
            ]
        ];

        $res = $this->request('PATCH', "/api/session/data/{$this->dataSource}/users/{$username}/permissions", $patch);

        if ($res['code'] !== 204 && $res['code'] !== 200) {
            throw new Exception("Failed to grant connection permissions to user: " . ($res['body']['message'] ?? 'Unknown Error'));
        }
    }

    /** Remove the READ permission previously granted to a generated client user. */
    public function revokeConnectionPermission(string $username, string $rdcConnectionId): void {
        $this->loginAdmin();
        $userPath = "/api/session/data/{$this->dataSource}/users/" . rawurlencode($username);
        $user = $this->request('GET', $userPath);
        if ($user['code'] === 404) {
            return;
        }
        if ($user['code'] !== 200) {
            throw new Exception('Could not verify Guacamole client account before revoking access.');
        }

        $patch = [[
            'op' => 'remove',
            'path' => '/connectionPermissions/' . $rdcConnectionId,
            'value' => 'READ',
        ]];
        $result = $this->request('PATCH', $userPath . '/permissions', $patch);
        if (!in_array($result['code'], [200, 204], true)) {
            throw new Exception('Failed to revoke Guacamole connection permission.');
        }
    }

    /**
     * Authenticate as a client user and get their token.
     */
    public function getClientToken(string $username, string $password): string {
        $url = $this->baseUrl . '/api/tokens';
        $ch = curl_init();
        
        $postData = http_build_query([
            'username' => $username,
            'password' => $password
        ]);

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $this->applyTlsOptions($ch);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception("Guacamole client token request failed: " . $error);
        }

        $decoded = json_decode($response, true);
        if ($httpCode !== 200 || !isset($decoded['authToken'])) {
            throw new Exception("Guacamole client authentication failed: " . ($decoded['message'] ?? 'Unknown error'));
        }

        return $decoded['authToken'];
    }

    /**
     * Fetch all active connections/tunnels currently running on RDConnect.
     */
    public function getActiveConnections(): array {
        $this->loginAdmin();
        $res = $this->request('GET', "/api/session/data/{$this->dataSource}/activeConnections");
        if ($res['code'] !== 200) {
            throw new Exception("Failed to fetch active connections: " . ($res['body']['message'] ?? 'Unknown Error'));
        }
        return $res['body'] ?? [];
    }

    /**
     * Terminate / Disconnect a specific active connection/tunnel.
     */
    public function terminateActiveConnection(string $activeConnectionId) {
        $this->loginAdmin();
        $patch = [
            [
                'op' => 'remove',
                'path' => '/' . $activeConnectionId
            ]
        ];
        $res = $this->request('PATCH', "/api/session/data/{$this->dataSource}/activeConnections", $patch);
        if ($res['code'] !== 204 && $res['code'] !== 200) {
            throw new Exception("Failed to terminate active connection: " . ($res['body']['message'] ?? 'Unknown Error'));
        }
    }

    /**
     * Fetch all connections configured in RDConnect with their parameters.
     */
    public function getConnections(): array {
        $this->loginAdmin();
        $res = $this->request('GET', "/api/session/data/{$this->dataSource}/connections");
        if ($res['code'] !== 200) {
            throw new Exception("Failed to fetch connections: " . ($res['body']['message'] ?? 'Unknown Error'));
        }
        
        $connections = $res['body'] ?? [];
        $detailedConnections = [];
        
        foreach ($connections as $id => $conn) {
            // Check if it's a connection rather than a group folder by verifying protocol
            if (empty($conn['protocol'])) {
                continue; 
            }
            
            // Always fetch individual connection details to ensure we get actual parameter values (hostname, port, username)
            try {
                $detailRes = $this->request('GET', "/api/session/data/{$this->dataSource}/connections/{$conn['identifier']}/parameters");
                if ($detailRes['code'] === 200 && !empty($detailRes['body'])) {
                    $conn['parameters'] = $detailRes['body'];
                }
            } catch (Exception $e) {
                error_log("Failed to fetch connection details for identifier {$conn['identifier']}: " . $e->getMessage());
            }
            
            $detailedConnections[$conn['identifier']] = $conn;
        }
        
        return $detailedConnections;
    }

    /**
     * Invalidate/revoke a Guacamole session token.
     */
    public function invalidateToken(string $token) {
        try {
            $this->loginAdmin();
            $this->request('DELETE', '/api/tokens/' . urlencode($token));
        } catch (Exception $e) {
            error_log("Failed to invalidate Guacamole token: " . $e->getMessage());
        }
    }

    public function getDataSource(): string {
        return $this->dataSource;
    }

    private function applyTlsOptions($ch): void {
        $verify = !empty($this->config['ssl_verify']);
        if (stripos((string)$this->baseUrl, 'https://') === 0) {
            $verify = ($this->config['ssl_verify'] ?? true) !== false;
        } else {
            $verify = false;
        }
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verify);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verify ? 2 : 0);
    }
}
