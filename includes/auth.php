<?php
function auth_user():?array{if(empty($_SESSION['uid']))return null;return DB::one('SELECT id,name,email,role FROM trendscope_users WHERE id=?',[(int)$_SESSION['uid']]);}
function require_auth(){if(!auth_user()){header('Location: login.php');exit;}}
function login_user($email,$password):bool{$u=DB::one('SELECT * FROM trendscope_users WHERE email=?',[$email]);if($u&&password_verify($password,$u['password_hash'])){$_SESSION['uid']=$u['id'];return true;}return false;}
function logout_user(){session_destroy();}
