<?php
declare(strict_types=1);

final class Store
{
    public function __construct(private string $file) {}
    public function read(): array
    {
        if (!is_file($this->file)) return ['admin' => null, 'accounts' => []];
        $data = json_decode((string) file_get_contents($this->file), true);
        return is_array($data) ? $data : ['admin' => null, 'accounts' => []];
    }
    public function write(array $data): void
    {
        $dir = dirname($this->file);
        if (!is_dir($dir)) mkdir($dir, 0700, true);
        $tmp = $this->file . '.tmp';
        file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        chmod($tmp, 0600);
        rename($tmp, $this->file);
    }
}

final class DirectAdmin
{
    public function __construct(private array $config) {}
    public function enabled(): bool { return ($this->config['enabled'] ?? false) === true; }
    public function create(string $user, string $password, int $quota): array
    {
        return $this->request('/CMD_API_POP', ['action'=>'create','domain'=>$this->config['domain'],'user'=>$user,'passwd'=>$password,'passwd2'=>$password,'quota'=>$quota]);
    }
    public function update(string $user, string $password, int $quota): array
    {
        $p = ['action'=>'modify','domain'=>$this->config['domain'],'user'=>$user,'quota'=>$quota];
        if ($password !== '') $p += ['passwd'=>$password,'passwd2'=>$password];
        return $this->request('/CMD_API_POP', $p);
    }
    public function delete(string $user): array
    {
        return $this->request('/CMD_API_POP', ['action'=>'delete','domain'=>$this->config['domain'],'select0'=>$user]);
    }
    private function request(string $path, array $fields): array
    {
        if (!$this->enabled()) return ['ok'=>true, 'message'=>'ローカル管理モードで保存しました'];
        $ch = curl_init(rtrim($this->config['url'], '/') . $path);
        curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query($fields), CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_HTTPAUTH=>CURLAUTH_BASIC, CURLOPT_USERPWD=>$this->config['username'].':'.$this->config['password'], CURLOPT_TIMEOUT=>20]);
        $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $error = curl_error($ch); curl_close($ch);
        if ($body === false || $code >= 400) return ['ok'=>false, 'message'=>$error ?: 'DirectAdmin HTTP '.$code];
        parse_str((string)$body, $result);
        return ['ok'=>(string)($result['error'] ?? '1') === '0', 'message'=>urldecode((string)($result['text'] ?? $result['details'] ?? '完了しました'))];
    }
}

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(24)); }
function require_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) throw new RuntimeException('セッションの有効期限が切れました'); }
function json_response(array $data, int $status=200): never { http_response_code($status); header('Content-Type: application/json; charset=UTF-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function clean_user(string $v): string { if (!preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/i', $v)) throw new InvalidArgumentException('メール名は英数字・._- のみ使用できます'); return strtolower($v); }
function seal(string $plain, string $key): string { $iv=random_bytes(12); $tag=''; $cipher=openssl_encrypt($plain,'aes-256-gcm',hash('sha256',$key,true),OPENSSL_RAW_DATA,$iv,$tag); return base64_encode($iv.$tag.$cipher); }
function unseal(string $sealed, string $key): string { $raw=base64_decode($sealed,true); if($raw===false||strlen($raw)<29)return ''; return (string)openssl_decrypt(substr($raw,28),'aes-256-gcm',hash('sha256',$key,true),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16)); }
