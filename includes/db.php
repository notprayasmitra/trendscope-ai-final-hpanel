<?php
class DB {
 private static ?PDO $pdo=null;
 public static function pdo(): PDO {
  if(self::$pdo)return self::$pdo;
  $c=require __DIR__.'/../config.php';
  if(($c['db_driver']??'sqlite')==='mysql'){
   $m=$c['mysql']; $dsn="mysql:host={$m['host']};port={$m['port']};dbname={$m['database']};charset=utf8mb4";
   self::$pdo=new PDO($dsn,$m['username'],$m['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
  } else {
   self::$pdo=new PDO('sqlite:'.$c['sqlite_path'],null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
   self::$pdo->exec('PRAGMA foreign_keys=ON');
  }
  return self::$pdo;
 }
 public static function all(string $sql,array $p=[]):array{$s=self::pdo()->prepare($sql);$s->execute($p);return $s->fetchAll();}
 public static function one(string $sql,array $p=[]):?array{$s=self::pdo()->prepare($sql);$s->execute($p);$r=$s->fetch();return $r?:null;}
 public static function exec(string $sql,array $p=[]):bool{$s=self::pdo()->prepare($sql);return $s->execute($p);}
 public static function lastId():int{return (int)self::pdo()->lastInsertId();}
 public static function insertIgnoreSearchPost(int $sid,int $pid):void{
  $c=require __DIR__.'/../config.php';
  if(($c['db_driver']??'sqlite')==='mysql') self::exec('INSERT IGNORE INTO trendscope_search_posts(search_id,post_id) VALUES(?,?)',[$sid,$pid]);
  else self::exec('INSERT OR IGNORE INTO trendscope_search_posts(search_id,post_id) VALUES(?,?)',[$sid,$pid]);
 }
}
