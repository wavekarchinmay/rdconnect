<?php
// app/services/RDConnectService.php

namespace App\Services;

use Exception;

class RDConnectService {
    private $baseUrl;
    private $adminUser;
    private $adminPass;
    private $dataSource = 'mysql'; // Default source for RDConnect database provider
    private $adminToken = null;

    public function __construct() {
        $config = require dirname(__DIR__, 2) . '/config/rdconnect.php';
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
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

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
            throw new Exception("RDConnect API connection failed: " . $error);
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
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception("RDConnect Admin Login connection failed: " . $error);
        }

        $decoded = json_decode($response, true);
        if ($httpCode !== 200 || !isset($decoded['authToken'])) {
            $msg = $decoded['message'] ?? 'Invalid admin credentials or endpoint.';
            throw new Exception("RDConnect Authentication Failed: " . $msg);
        }

        $this->adminToken = $decoded['authToken'];
        $this->dataSource = $decoded['dataSource'] ?? 'mysql';
        return $this->adminToken;
    }

    /**
     * Create connection in RDConnect and return its identifier.
     */
    public function createConnection(array $connectionData): string {
        $this->loginAdmin();

        $maxConns = !empty($connectionData['allow_sharing']) ? '100' : '1';
        $body = [
            'parentIdentifier' => 'ROOT',
            'name' => $connectionData['name'],
            'protocol' => $connectionData['protocol'],
            'parameters' => [
                'hostname' => $connectionData['host'],
                'port' => (string)$connectionData['port']
            ],
            'attributes' => [
                'max-connections' => $maxConns,
                'max-connections-per-user' => $maxConns
            ]
        ];

        if (!empty($connectionData['username'])) {
            $body['parameters']['username'] = $connectionData['username'];
        }
        if (!empty($connectionData['password_decrypted'])) {
            $body['parameters']['password'] = $connectionData['password_decrypted'];
        }

        if (!empty($connectionData['sftp_enable'])) {
            $body['parameters']['enable-sftp'] = 'true';
            if (!empty($connectionData['sftp_host'])) {
                $body['parameters']['sftp-hostname'] = $connectionData['sftp_host'];
            }
            if (!empty($connectionData['sftp_port'])) {
                $body['parameters']['sftp-port'] = (string)$connectionData['sftp_port'];
            }
            if (!empty($connectionData['sftp_username'])) {
                $body['parameters']['sftp-username'] = $connectionData['sftp_username'];
            }
            if (!empty($connectionData['sftp_password_decrypted'])) {
                $body['parameters']['sftp-password'] = $connectionData['sftp_password_decrypted'];
            }
            if (!empty($connectionData['sftp_directory'])) {
                $body['parameters']['sftp-directory'] = $connectionData['sftp_directory'];
            }
        }

        $config = require dirname(__DIR__, 2) . '/config/rdconnect.php';
        $protocol = $connectionData['protocol'];
        if (isset($config['defaults'][$protocol])) {
            $body['parameters'] = array_merge($config['defaults'][$protocol], $body['parameters']);
        }

        // Enforce safe defaults for RDP if not explicitly specified
        if ($protocol === 'rdp') {
            if (!isset($body['parameters']['ignore-cert'])) {
                $body['parameters']['ignore-cert'] = 'true';
            }
            if (!isset($body['parameters']['security'])) {
                $body['parameters']['security'] = 'any';
            }
        }

        // Ensure all parameters are strings as expected by Guacamole API
        foreach ($body['parameters'] as $k => $v) {
            if (is_bool($v)) {
                $body['parameters'][$k] = $v ? 'true' : 'false';
            } else {
                $body['parameters'][$k] = (string)$v;
            }
        }

        $res = $this->request('POST', "/api/session/data/{$this->dataSource}/connections", $body);
        
        if ($res['code'] !== 200 || !isset($res['body']['identifier'])) {
            throw new Exception("Failed to create connection in RDConnect: " . ($res['body']['message'] ?? 'Unknown Error'));
        }

        return $res['body']['identifier'];
    }

    /**
     * Update connection in RDConnect.
     */
    public function updateConnection(string $rdcConnectionId, array $connectionData) {
        $this->loginAdmin();

        $maxConns = !empty($connectionData['allow_sharing']) ? '100' : '1';
        $body = [
            'parentIdentifier' => 'ROOT',
            'name' => $connectionData['name'],
            'protocol' => $connectionData['protocol'],
            'parameters' => [
                'hostname' => $connectionData['host'],
                'port' => (string)$connectionData['port']
            ],
            'attributes' => [
                'max-connections' => $maxConns,
                'max-connections-per-user' => $maxConns
            ]
        ];

        if (!empty($connectionData['username'])) {
            $body['parameters']['username'] = $connectionData['username'];
        }
        if (!empty($connectionData['password_decrypted'])) {
            $body['parameters']['password'] = $connectionData['password_decrypted'];
        }

        if (!empty($connectionData['sftp_enable'])) {
            $body['parameters']['enable-sftp'] = 'true';
            if (!empty($connectionData['sftp_host'])) {
                $body['parameters']['sftp-hostname'] = $connectionData['sftp_host'];
            }
            if (!empty($connectionData['sftp_port'])) {
                $body['parameters']['sftp-port'] = (string)$connectionData['sftp_port'];
            }
            if (!empty($connectionData['sftp_username'])) {
                $body['parameters']['sftp-username'] = $connectionData['sftp_username'];
            }
            if (!empty($connectionData['sftp_password_decrypted'])) {
                $body['parameters']['sftp-password'] = $connectionData['sftp_password_decrypted'];
            }
            if (!empty($connectionData['sftp_directory'])) {
                $body['parameters']['sftp-directory'] = $connectionData['sftp_directory'];
            }
        }

        $config = require dirname(__DIR__, 2) . '/config/rdconnect.php';
        $protocol = $connectionData['protocol'];
        if (isset($config['defaults'][$protocol])) {
            $body['parameters'] = array_merge($config['defaults'][$protocol], $body['parameters']);
        }

        // Enforce safe defaults for RDP if not explicitly specified
        if ($protocol === 'rdp') {
            if (!isset($body['parameters']['ignore-cert'])) {
                $body['parameters']['ignore-cert'] = 'true';
            }
            if (!isset($body['parameters']['security'])) {
                $body['parameters']['security'] = 'any';
            }
        }

        // Ensure all parameters are strings as expected by Guacamole API
        foreach ($body['parameters'] as $k => $v) {
            if (is_bool($v)) {
                $body['parameters'][$k] = $v ? 'true' : 'false';
            } else {
                $body['parameters'][$k] = (string)$v;
            }
        }

        $res = $this->request('PUT', "/api/session/data/{$this->dataSource}/connections/{$rdcConnectionId}", $body);

        if ($res['code'] !== 204 && $res['code'] !== 200) {
            throw new Exception("Failed to update connection in RDConnect: " . ($res['body']['message'] ?? 'Unknown Error'));
        }
    }

    /**
     * Delete connection in RDConnect.
     */
    public function deleteConnection(string $rdcConnectionId) {
        $this->loginAdmin();
        $res = $this->request('DELETE', "/api/session/data/{$this->dataSource}/connections/{$rdcConnectionId}");

        if ($res['code'] !== 204 && $res['code'] !== 200) {
            throw new Exception("Failed to delete connection from RDConnect: " . ($res['body']['message'] ?? 'Unknown Error'));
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
                throw new Exception("Failed to update RDConnect user: " . ($updateRes['body']['message'] ?? 'Unknown Error'));
            }
        } else {
            // Create user
            $createRes = $this->request('POST', "/api/session/data/{$this->dataSource}/users", $body);
            if ($createRes['code'] !== 200 && $createRes['code'] !== 204) {
                throw new Exception("Failed to create RDConnect user: " . ($createRes['body']['message'] ?? 'Unknown Error'));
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
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception("RDConnect Client Token connection failed: " . $error);
        }

        $decoded = json_decode($response, true);
        if ($httpCode !== 200 || !isset($decoded['authToken'])) {
            throw new Exception("RDConnect Client Authentication Failed: " . ($decoded['message'] ?? 'Unknown error'));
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
}
