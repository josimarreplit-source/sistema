<?php
class AuthController {
    private $db;
    public function __construct(Database $database) { $this->db = $database->pdo(); }

    public function register($data) {
        $nome = isset($data['name']) ? trim($data['name']) : null;
        $telefone = isset($data['phone']) ? preg_replace('/\D+/', '', $data['phone']) : null;
        $senha = isset($data['password']) ? $data['password'] : null;
        if (!$nome || !$telefone || !$senha) { return ['ok' => false, 'msg' => 'Dados obrigatórios ausentes']; }

        $stmt = $this->db->prepare('SELECT id FROM usuarios WHERE telefone = ? LIMIT 1');
        $stmt->execute([$telefone]);
        if ($stmt->fetch()) { return ['ok' => false, 'msg' => 'Telefone já cadastrado']; }

        $hash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('INSERT INTO usuarios (nome, telefone, senha, tipo, ativo) VALUES (?, ?, ?, "cliente", 1)');
        $stmt->execute([$nome, $telefone, $hash]);
        $userId = (int)$this->db->lastInsertId();

        $logradouro = isset($data['street']) ? trim($data['street']) : '';
        $numero = isset($data['number']) ? trim($data['number']) : '';
        $bairro = isset($data['neighborhood']) ? trim($data['neighborhood']) : '';
        $cep = isset($data['cep']) ? preg_replace('/\D+/', '', $data['cep']) : '';
        $cidade = isset($data['city']) ? trim($data['city']) : '';
        $estado = isset($data['state']) ? trim($data['state']) : '';
        if ($logradouro && $numero && $bairro && $cep) {
            $stmt = $this->db->prepare('INSERT INTO enderecos (usuario_id, apelido, logradouro, numero, complemento, bairro, cidade, estado, cep, padrao) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
            $stmt->execute([$userId, 'Principal', $logradouro, $numero, isset($data['reference']) ? trim($data['reference']) : '', $bairro, $cidade, $estado, $cep]);
        }

        return ['ok' => true, 'user' => ['id' => $userId, 'name' => $nome, 'phone' => $telefone, 'tipo' => 'cliente']];
    }

    public function login($phone, $password) {
        $telefone = preg_replace('/\D+/', '', (string)$phone);
        $stmt = $this->db->prepare('SELECT id, nome, telefone, senha, tipo, ativo FROM usuarios WHERE telefone = ? LIMIT 1');
        $stmt->execute([$telefone]);
        $user = $stmt->fetch();
        if (!$user) { return ['ok' => false, 'msg' => 'Usuário não encontrado']; }
        if (!$user['ativo']) { return ['ok' => false, 'msg' => 'Usuário inativo']; }
        if (!password_verify($password, $user['senha'])) { return ['ok' => false, 'msg' => 'Senha incorreta']; }
        return ['ok' => true, 'user' => ['id' => (int)$user['id'], 'name' => $user['nome'], 'phone' => $user['telefone'], 'tipo' => $user['tipo'] ?? 'cliente']];
    }

    public function resetRequest($phone, $name) {
        $telefone = preg_replace('/\D+/', '', (string)$phone);
        $stmt = $this->db->prepare('SELECT id, nome FROM usuarios WHERE telefone = ? LIMIT 1');
        $stmt->execute([$telefone]);
        $user = $stmt->fetch();
        if (!$user) { return ['ok' => false, 'msg' => 'Usuário não encontrado']; }
        if (mb_strtolower(trim($name)) !== mb_strtolower(trim($user['nome']))) { return ['ok' => false, 'msg' => 'Nome não confere']; }
        $token = bin2hex(random_bytes(32));
        $expires = (new DateTime('+30 minutes'))->format('Y-m-d H:i:s');
        $stmt = $this->db->prepare('INSERT INTO password_reset_tokens (usuario_id, token, expires_at) VALUES (?, ?, ?)');
        $stmt->execute([(int)$user['id'], $token, $expires]);
        return ['ok' => true, 'token' => $token];
    }

    public function resetConfirm($token, $newPassword, $confirmPassword) {
        if (!$token || !$newPassword || !$confirmPassword) { return ['ok' => false, 'msg' => 'Dados obrigatórios ausentes']; }
        if ($newPassword !== $confirmPassword) { return ['ok' => false, 'msg' => 'As senhas não coincidem']; }
        $stmt = $this->db->prepare('SELECT usuario_id, expires_at FROM password_reset_tokens WHERE token = ? LIMIT 1');
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        if (!$row) { return ['ok' => false, 'msg' => 'Token inválido']; }
        if (new DateTime() > new DateTime($row['expires_at'])) { return ['ok' => false, 'msg' => 'Token expirado']; }
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('UPDATE usuarios SET senha = ? WHERE id = ?');
        $stmt->execute([$hash, (int)$row['usuario_id']]);
        $stmt = $this->db->prepare('DELETE FROM password_reset_tokens WHERE token = ?');
        $stmt->execute([$token]);
        return ['ok' => true];
    }

    public function updateProfile($data) {
        $userId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
        if ($userId <= 0) { return ['ok' => false, 'msg' => 'Usuário inválido']; }

        $nome = isset($data['name']) ? trim($data['name']) : null;
        $telefone = isset($data['phone']) ? preg_replace('/\D+/', '', $data['phone']) : null;
        if ($nome) {
            $stmt = $this->db->prepare('UPDATE usuarios SET nome = ? WHERE id = ?');
            $stmt->execute([$nome, $userId]);
        }
        if ($telefone) {
            $stmt = $this->db->prepare('UPDATE usuarios SET telefone = ? WHERE id = ?');
            $stmt->execute([$telefone, $userId]);
        }
        if (isset($data['password']) && $data['password']) {
            $stmt = $this->db->prepare('UPDATE usuarios SET senha = ? WHERE id = ?');
            $stmt->execute([password_hash($data['password'], PASSWORD_DEFAULT), $userId]);
        }

        $logradouro = isset($data['street']) ? trim($data['street']) : '';
        $numero = isset($data['number']) ? trim($data['number']) : '';
        $bairro = isset($data['neighborhood']) ? trim($data['neighborhood']) : '';
        $cep = isset($data['cep']) ? preg_replace('/\D+/', '', $data['cep']) : '';
        $cidade = isset($data['city']) ? trim($data['city']) : '';
        $estado = isset($data['state']) ? trim($data['state']) : '';
        $ref = isset($data['reference']) ? trim($data['reference']) : '';
        if ($logradouro && $numero && $bairro && $cep) {
            $stmt = $this->db->prepare('SELECT id FROM enderecos WHERE usuario_id = ? AND padrao = 1 LIMIT 1');
            $stmt->execute([$userId]);
            $addr = $stmt->fetch();
            if ($addr) {
                $stmt = $this->db->prepare('UPDATE enderecos SET logradouro = ?, numero = ?, complemento = ?, bairro = ?, cidade = ?, estado = ?, cep = ? WHERE id = ?');
                $stmt->execute([$logradouro, $numero, $ref, $bairro, $cidade, $estado, $cep, (int)$addr['id']]);
            } else {
                $stmt = $this->db->prepare('INSERT INTO enderecos (usuario_id, apelido, logradouro, numero, complemento, bairro, cidade, estado, cep, padrao) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
                $stmt->execute([$userId, 'Principal', $logradouro, $numero, $ref, $bairro, $cidade, $estado, $cep]);
            }
        }

        $stmt = $this->db->prepare('SELECT id, nome, telefone, tipo FROM usuarios WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        return ['ok' => true, 'user' => ['id' => (int)$user['id'], 'name' => $user['nome'], 'phone' => $user['telefone'], 'tipo' => $user['tipo'] ?? 'cliente']];
    }
}
