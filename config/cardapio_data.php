<?php
header('Content-Type: application/json; charset=utf-8');
$pdo = new PDO("mysql:host=localhost;dbname=SEUBANCO;charset=utf8mb4","USUARIO","SENHA",[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$q=$pdo->query("SELECT id,nome,descricao,fatias,preco_pequena,preco_media,preco_grande FROM tamanhos_pizza WHERE ativo=1 ORDER BY ordem ASC");
echo json_encode(["tamanhos"=>$q->fetchAll(PDO::FETCH_ASSOC)]);
