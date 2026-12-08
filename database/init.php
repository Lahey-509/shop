<?php
$f = __DIR__.'/eshop.db';
if (file_exists($f)) unlink($f);
$db = new PDO('sqlite:'.$f);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__.'/schema.sql'));
$db->exec(file_get_contents(__DIR__.'/seed.sql'));
$q = $db->prepare('INSERT INTO utilisateur(login,mot_de_passe,nom,role) VALUES(?,?,?,?)');
foreach ([['admin','admin123','Administrateur','administrateur'],['gestion','gestion123','Gestionnaire','gestionnaire']] as [$l,$p,$n,$r])
    $q->execute([$l, password_hash($p, PASSWORD_DEFAULT), $n, $r]);
echo "Base E-Shop créée.\n";
