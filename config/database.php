<?php
require_once __DIR__ . '/session.php';

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $pdo;

    public function __construct() {
        // Usa variáveis de ambiente se disponíveis, senão usa valores padrão para desenvolvimento local
        $this->host = getenv('DB_HOST') ?: 'localhost'; // Host do banco de dados (voltando para localhost)
        $this->db_name = getenv('DB_NAME') ?: 'f36d2f13_PizzariaSaoPaulo'; // Nome do banco de dados
        $this->username = getenv('DB_USER') ?: 'f36d2f13_AdmPizzariaSaoPaulo'; // Usuário do banco de dados
        $this->password = getenv('DB_PASS') ?: '172517lila.!'; // Senha do banco de dados
        
        try {
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            
            // Removido o código de SSL para evitar problemas de conexão em ambientes de hospedagem compartilhada
            
            $this->pdo = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password,
                $options
            );
        } catch (PDOException $e) {
            if (function_exists('logSecurityEvent')) {
                logSecurityEvent('DATABASE_CONNECTION_FAILED', $e->getMessage());
            } else {
                error_log('Database connection failed: ' . $e->getMessage());
            }
            die("Erro de conexão com o banco de dados. Por favor, tente novamente mais tarde.");
        }
    }

    public function pdo() {
        return $this->pdo;
    }

    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            if (function_exists('logSecurityEvent')) {
                logSecurityEvent('DATABASE_QUERY_FAILED', $e->getMessage());
            } else {
                error_log('Database query failed: ' . $e->getMessage());
            }
            throw $e;
        }
    }

    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    public function insert($table, $data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        
        $this->query($sql, $data);
        return $this->pdo->lastInsertId();
    }

    public function update($table, $data, $where, $whereParams = []) {
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "{$key} = :{$key}";
        }
        $setClause = implode(', ', $set);
        
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge($data, $whereParams);
        
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
}
