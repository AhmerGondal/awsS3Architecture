<?php declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require __DIR__ . '/../vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

$env = getenv('FILES_ENABLED');
$FILES_ENABLED = filter_var($env !== false ? $env : 'true', FILTER_VALIDATE_BOOLEAN);
$S3_BUCKET = (string)(getenv('S3_BUCKET') ?: '');
$S3_REGION = (string)(getenv('S3_REGION') ?: 'us-east-1');
$S3_KEY    = (string)(getenv('S3_KEY') ?: '');
$S3_SECRET = (string)(getenv('S3_SECRET') ?: '');
$GET_TTL   = (int)(getenv('SIGNED_GET_TTL') ?: '300');
$PUT_TTL   = (int)(getenv('SIGNED_PUT_TTL') ?: '300');

if (!$FILES_ENABLED) {
  http_response_code(503);
  echo json_encode(['error' => 'Files API is disabled']); exit;
}

if ($S3_BUCKET === '') {
  http_response_code(500);
  echo json_encode(['error' => 'S3 bucket not configured']); exit;
}

$creds = ($S3_KEY && $S3_SECRET) ? ['key' => $S3_KEY, 'secret' => $S3_SECRET] : null;
$S3 = new S3Client([
  'version' => 'latest',
  'region'  => $S3_REGION,
  'credentials' => $creds,
]);

function bad($code, $msg) { http_response_code($code); echo json_encode(['error'=>$msg]); exit; }
function ok($obj) { echo json_encode($obj); exit; }

$raw = file_get_contents('php://input') ?: '{}';
$in  = json_decode($raw, true) ?: [];
$action = (string)($in['action'] ?? '');
$company = normalizeCompany((string)($in['company'] ?? ''));
$token = (string)($in['token'] ?? '');

if (!validateToken($token, $company)) {
  bad(401, 'Unauthorized');
}

switch ($action) {
  case 'list':
    $prefix = (string)($in['prefix'] ?? '');
    $clean  = trimPrefix($prefix);
    $root   = companyRoot($company);
    $target = $root . $clean; // keep trailing slash as provided
    ok(listOneLevel($target));
    break;

  case 'signedUrl':
    $key = (string)($in['key'] ?? '');
    if (!isTenantKey($key, $company)) bad(400, 'Key outside tenant root');
    $cmd = $S3->getCommand('GetObject', ['Bucket'=>$GLOBALS['S3_BUCKET'],'Key'=>$key]);
    $req = $S3->createPresignedRequest($cmd, "+{$GLOBALS['GET_TTL']} seconds");
    ok(['url' => (string)$req->getUri()]);
    break;

  case 'putSigned':
    $key = (string)($in['key'] ?? '');
    $ct  = (string)($in['contentType'] ?? 'application/octet-stream');
    if (!isTenantKey($key, $company)) bad(400, 'Key outside tenant root');
    $cmd = $S3->getCommand('PutObject', ['Bucket'=>$GLOBALS['S3_BUCKET'],'Key'=>$key,'ContentType'=>$ct]);
    $req = $S3->createPresignedRequest($cmd, "+{$GLOBALS['PUT_TTL']} seconds");
    ok([ 'request' => [
      'url' => (string)$req->getUri(),
      'method' => 'PUT',
      'headers' => ['Content-Type' => $ct]
    ]]);
    break;

  case 'delete':
    $key = (string)($in['key'] ?? '');
    if (!isTenantKey($key, $company)) bad(400, 'Key outside tenant root');
    try {
      $S3->deleteObject(['Bucket'=>$GLOBALS['S3_BUCKET'],'Key'=>$key]);
      ok(['ok' => true]);
    } catch (AwsException $e) {
      bad(500, 'Delete failed: '.$e->getAwsErrorMessage());
    }
    break;

  default:
    bad(400, 'Unknown action');
}

/* ---------- helpers ---------- */

function normalizeCompany(string $raw): string {
  $raw = trim($raw);
  if ($raw === '') return 'default';
  $slug = strtolower(preg_replace('/[^A-Za-z0-9_\-]/', '', $raw));
  return $slug !== '' ? $slug : 'default';
}

function companyRoot(string $company): string {
  return $company . '/Leases/';
}

function trimPrefix(string $p): string {
  $p = ltrim($p, '/');
  return $p; // keep trailing slash if provided
}

function isTenantKey(string $key, string $company): bool {
  return str_starts_with($key, companyRoot($company));
}

function listOneLevel(string $prefix): array {
  $s3 = $GLOBALS['S3'];
  $bucket = $GLOBALS['S3_BUCKET'];

  $params = [
    'Bucket' => $bucket,
    'Prefix' => $prefix,
    'Delimiter' => '/',
    'MaxKeys' => 1000,
  ];

  $out = [];

  try {
    $res = $s3->listObjectsV2($params);
    // Folders
    foreach ((array)($res['CommonPrefixes'] ?? []) as $cp) {
      $k = rtrim((string)$cp['Prefix'], '/');
      $out[] = ['type'=>'folder', 'Key' => $k];
    }
    // Files
    foreach ((array)($res['Contents'] ?? []) as $obj) {
      if ((string)$obj['Key'] === rtrim($prefix,'/')) continue; // skip the folder marker itself
      $out[] = [
        'type' => 'file',
        'Key'  => (string)$obj['Key'],
        'LastModified' => isset($obj['LastModified']) ? gmdate('c', strtotime((string)$obj['LastModified'])) : null,
        'Size' => (int)$obj['Size'],
      ];
    }
  } catch (AwsException $e) {
    bad(500, 'List failed: '.$e->getAwsErrorMessage());
  }
  // Sort folders first, then files (by Key)
  usort($out, function($a, $b) {
    if ($a['type'] !== $b['type']) return $a['type']==='folder' ? -1 : 1;
    return strcmp($a['Key'], $b['Key']);
  });
  return $out;
}

function validateToken(string $token, string $company): bool {
  // TODO: Implement your auth check. For demo purposes, allow empty or any token.
  return true;
}
