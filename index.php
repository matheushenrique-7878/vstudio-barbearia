<?php
require 'conexao.php';

if (isset($_SESSION['usuario_id'])) {
    header("Location: dash.board.php");
} else {
    header("Location: login.php");
}
exit;
?>
