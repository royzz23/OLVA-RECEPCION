<?php
declare(strict_types=1);
namespace App\Http;
final class Request {
    public static function body(): array {
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) throw new ApiException(413,'Solicitud demasiado grande.');
        try { $data=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new ApiException(400,'JSON inválido.'); }
        if (!is_array($data)) throw new ApiException(400,'Se requiere un objeto JSON.');
        return $data;
    }
    public static function text(array $body,string $key,int $max=100): string {
        $value=$body[$key]??null;
        if (!is_string($value) || trim($value)==='' || strlen($value)>$max) throw new ApiException(422,"Campo inválido: $key.");
        return trim($value);
    }
    public static function integer(array $body,string $key): int {
        $v=$body[$key]??null;
        if ((!is_int($v) && !(is_string($v)&&ctype_digit($v))) || (int)$v<1) throw new ApiException(422,"Campo inválido: $key.");
        return (int)$v;
    }
    public static function send(array $data,int $status=200): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); exit;
    }
}
