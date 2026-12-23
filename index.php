<?php
// Page d'accueil : redirige vers le tableau de bord (ou le login si non connecté)
require_once __DIR__ . '/includes/auth.php';
rediriger(empty($_SESSION['utilisateur']) ? 'login.php' : 'dashboard.php');
