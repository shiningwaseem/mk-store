<?php
declare(strict_types=1);
require __DIR__.'/config/bootstrap.php';
if(PHP_SAPI!=='cli'){http_response_code(404);exit('Not found.');}
if(Database::one('SELECT id FROM admins LIMIT 1')){fwrite(STDERR,"An admin already exists; installer stopped.\n");exit(1);}
$name=trim((string)($argv[1]??''));$email=strtolower(trim((string)($argv[2]??'')));$password=(string)($argv[3]??'');
if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<14){fwrite(STDERR,"Usage: php install-admin.php \"Admin name\" admin@example.com \"Long-random-password\" (minimum 14 characters)\n");exit(2);}
$role=Database::one("SELECT id FROM admin_roles WHERE slug='super-admin'");if(!$role)throw new RuntimeException('Import database/database.sql first.');
Database::execute('INSERT INTO admins(role_id,name,email,password_hash,status) VALUES(?,?,?,?,1)',[(int)$role['id'],$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
echo "Super admin created. Remove or rename install-admin.php now.\n";
