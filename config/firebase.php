<?php
// Firebase Firestore Configuration
require_once __DIR__ . '/../vendor/autoload.php';

use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Client;

class FirebaseDB {
    private static $instance = null;
    private $http;
    private $credentials;
    private $projectId;
    private $baseDocumentsUrl;
    
    private function __construct() {
        try {
            $credentialsPath = __DIR__ . '/firebase_credentials.json';
            $credentialsJson = json_decode((string)file_get_contents($credentialsPath), true);
            if (!is_array($credentialsJson) || empty($credentialsJson['project_id'])) {
                throw new Exception('Invalid firebase_credentials.json: missing project_id');
            }

            $this->projectId = $credentialsJson['project_id'];
            $this->baseDocumentsUrl = 'https://firestore.googleapis.com/v1/projects/' . $this->projectId . '/databases/(default)/documents';
            $this->credentials = new ServiceAccountCredentials(
                ['https://www.googleapis.com/auth/datastore'],
                $credentialsPath
            );
            $this->http = new Client(['timeout' => 15]);
        } catch (Exception $e) {
            error_log("Firebase initialization error: " . $e->getMessage());
            throw $e;
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getDatabase() {
        return $this;
    }
    
    public function getAuth() {
        return null;
    }

    private function getAccessToken() {
        $token = $this->credentials->fetchAuthToken();
        if (empty($token['access_token'])) {
            throw new Exception('Unable to get Google access token');
        }
        return $token['access_token'];
    }

    private function request($method, $url, $json = null, $query = []) {
        $options = [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getAccessToken(),
                'Content-Type' => 'application/json',
            ],
        ];
        if ($json !== null) {
            $options['json'] = $json;
        }
        if (!empty($query)) {
            $options['query'] = $query;
        }

        $response = $this->http->request($method, $url, $options);
        $body = (string)$response->getBody();
        return $body !== '' ? json_decode($body, true) : [];
    }

    private function encodeFirestoreValue($value) {
        if (is_bool($value)) {
            return ['booleanValue' => $value];
        }
        if (is_int($value)) {
            return ['integerValue' => (string)$value];
        }
        if (is_float($value)) {
            return ['doubleValue' => $value];
        }
        if (is_null($value)) {
            return ['nullValue' => null];
        }
        if (is_array($value)) {
            $isAssoc = array_keys($value) !== range(0, count($value) - 1);
            if ($isAssoc) {
                $fields = [];
                foreach ($value as $k => $v) {
                    $fields[$k] = $this->encodeFirestoreValue($v);
                }
                return ['mapValue' => ['fields' => $fields]];
            }
            $values = [];
            foreach ($value as $v) {
                $values[] = $this->encodeFirestoreValue($v);
            }
            return ['arrayValue' => ['values' => $values]];
        }
        return ['stringValue' => (string)$value];
    }

    private function decodeFirestoreValue($value) {
        if (array_key_exists('stringValue', $value)) {
            return $value['stringValue'];
        }
        if (array_key_exists('integerValue', $value)) {
            return (int)$value['integerValue'];
        }
        if (array_key_exists('doubleValue', $value)) {
            return (float)$value['doubleValue'];
        }
        if (array_key_exists('booleanValue', $value)) {
            return (bool)$value['booleanValue'];
        }
        if (array_key_exists('nullValue', $value)) {
            return null;
        }
        if (array_key_exists('timestampValue', $value)) {
            return $value['timestampValue'];
        }
        if (isset($value['mapValue']['fields'])) {
            $decoded = [];
            foreach ($value['mapValue']['fields'] as $k => $v) {
                $decoded[$k] = $this->decodeFirestoreValue($v);
            }
            return $decoded;
        }
        if (isset($value['arrayValue']['values'])) {
            return array_map(fn($v) => $this->decodeFirestoreValue($v), $value['arrayValue']['values']);
        }
        return null;
    }

    private function encodeDocumentFields(array $data) {
        $fields = [];
        foreach ($data as $k => $v) {
            $fields[$k] = $this->encodeFirestoreValue($v);
        }
        return $fields;
    }

    private function decodeDocument(array $document) {
        $fields = $document['fields'] ?? [];
        $data = [];
        foreach ($fields as $k => $v) {
            $data[$k] = $this->decodeFirestoreValue($v);
        }
        if (!isset($data['id']) && !empty($document['name'])) {
            $parts = explode('/', $document['name']);
            $data['id'] = end($parts);
        }
        return $data;
    }

    private function documentUrl($path, $id) {
        return $this->baseDocumentsUrl . '/' . trim($path, '/') . '/' . rawurlencode((string)$id);
    }
    
    // Get all documents from collection
    public function getAll($path) {
        try {
            $url = $this->baseDocumentsUrl . '/' . trim($path, '/');
            $payload = $this->request('GET', $url);
            $results = [];
            foreach (($payload['documents'] ?? []) as $document) {
                $decoded = $this->decodeDocument($document);
                $results[(string)$decoded['id']] = $decoded;
            }
            return $results;
        } catch (Exception $e) {
            error_log("Firebase get error: " . $e->getMessage());
            return [];
        }
    }
    
    // Get single document by ID
    public function get($path, $id) {
        try {
            $url = $this->documentUrl($path, $id);
            $payload = $this->request('GET', $url);
            return $this->decodeDocument($payload);
        } catch (Exception $e) {
            error_log("Firebase get single error: " . $e->getMessage());
            return null;
        }
    }
    
    // Create new document with generated ID
    public function create($path, $data) {
        try {
            $url = $this->baseDocumentsUrl . '/' . trim($path, '/');
            $payload = $this->request('POST', $url, [
                'fields' => $this->encodeDocumentFields($data),
            ]);
            if (!empty($payload['name'])) {
                $parts = explode('/', $payload['name']);
                return end($parts);
            }
            return false;
        } catch (Exception $e) {
            error_log("Firebase create error: " . $e->getMessage());
            return false;
        }
    }
    
    // Update document
    public function update($path, $id, $data) {
        try {
            $url = $this->documentUrl($path, $id);
            $query = [];
            foreach (array_keys($data) as $field) {
                $query['updateMask.fieldPaths'][] = $field;
            }
            $this->request('PATCH', $url, [
                'fields' => $this->encodeDocumentFields($data),
            ], $query);
            return true;
        } catch (Exception $e) {
            error_log("Firebase update error: " . $e->getMessage());
            return false;
        }
    }
    
    // Set document (create or replace)
    public function set($path, $id, $data) {
        try {
            $url = $this->documentUrl($path, $id);
            $this->request('PATCH', $url, [
                'fields' => $this->encodeDocumentFields($data),
            ]);
            return $id;
        } catch (Exception $e) {
            error_log("Firebase set error: " . $e->getMessage());
            return false;
        }
    }
    
    // Delete document
    public function delete($path, $id) {
        try {
            $url = $this->documentUrl($path, $id);
            $this->request('DELETE', $url);
            return true;
        } catch (Exception $e) {
            error_log("Firebase delete error: " . $e->getMessage());
            return false;
        }
    }
    
    // Query by field
    public function query($path, $field, $value) {
        try {
            $url = 'https://firestore.googleapis.com/v1/projects/' . $this->projectId . '/databases/(default)/documents:runQuery';
            $payload = $this->request('POST', $url, [
                'structuredQuery' => [
                    'from' => [
                        ['collectionId' => trim($path, '/')],
                    ],
                    'where' => [
                        'fieldFilter' => [
                            'field' => ['fieldPath' => $field],
                            'op' => 'EQUAL',
                            'value' => $this->encodeFirestoreValue($value),
                        ],
                    ],
                ],
            ]);
            $results = [];
            foreach ($payload as $row) {
                if (empty($row['document'])) {
                    continue;
                }
                $results[] = $this->decodeDocument($row['document']);
            }
            return $results;
        } catch (Exception $e) {
            error_log("Firebase query error: " . $e->getMessage());
            return [];
        }
    }
}

function getFirebaseDB() {
    return FirebaseDB::getInstance();
}

function getFirebaseAuth() {
    return FirebaseDB::getInstance()->getAuth();
}
?>
