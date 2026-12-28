<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Fábrica de conexão PDO (singleton de processo).
 *
 * - Charset utf8mb4 (suporte completo a acentos/emoji)
 * - Exceções habilitadas (ERRMODE_EXCEPTION)
 * - Prepared statements REAIS (EMULATE_PREPARES = false) -> segurança
 * - Erro de conexão é logado, mas a mensagem ao usuário é genérica
 */
final class Database
{
    private static ?PDO $pdo = null;

    /** Já esgotou as tentativas neste request: não faz o visitante esperar de novo. */
    private static bool $semConexao = false;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = Env::require('DB_HOST');
        $port = Env::get('DB_PORT', '3306');
        $name = Env::require('DB_NAME');
        $user = Env::require('DB_USER');
        $pass = Env::get('DB_PASSWORD', '') ?? '';

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $name
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ];

        try {
            self::$pdo = self::abrir($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            self::$semConexao = true;
            // Detalhe vai só para o log; usuário recebe mensagem genérica.
            error_log('[Database] Falha de conexão: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível conectar ao banco de dados.', 0, $e);
        }

        return self::$pdo;
    }

    /**
     * Rajada de visitas esgota as conexões simultâneas da hospedagem, e a vaga
     * volta em instantes: tenta por até ~1 s antes de desistir.
     *
     * @param array<int,mixed> $options
     */
    private static function abrir(string $dsn, string $user, string $pass, array $options): PDO
    {
        for ($espera = 100000; ; $espera *= 2) {
            try {
                return new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                // 1040 e 1203: sem vaga; 1226: limite do usuário na hospedagem compartilhada
                $semVaga = preg_match('/\[(1040|1203|1226)\]/', $e->getMessage()) === 1;
                if (!$semVaga || self::$semConexao || $espera > 400000) {
                    throw $e;
                }
                usleep($espera + random_int(0, 50000));
            }
        }
    }

    /**
     * Útil para testes/reset de estado.
     */
    public static function reset(): void
    {
        self::$pdo = null;
        self::$semConexao = false;
    }
}
