<?php
require_once 'config.php';

$query = "select * from users where isadmin=1";
$stmt = $db->prepare($query);
$stmt->execute();
$admin = $stmt->fetchALL(PDO::FETCH_ASSOC);

$sessionId = Auth::getInstance()->getSid();
$isAdmin = false;
foreach($admin as $admin) {
    if($admin['id'] == $_SESSION['userid'] && $sessionId == $_COOKIE['PHPSESSID'] ) {
        $isAdmin = true;
    }
}
if(!$isAdmin) {
        echo 'Accès interdit !';
        exit;
    }


?><!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <title>Cracks are forming</title>
        <script type="text/javascript" src="script.js"></script>
    </head>
    <body>
        <h1>Création code reset</h1>
        <form method="post">
            <p>
                <input type="text" name="login" placeholder="login" />
                <input type="submit" name="valid" value="Obtenir le lien" />
            </p>
        </form>
        <p>Envoyer ce code à l'utilisateur qui a oublié son mdp</p>
        <?php if(!empty($_REQUEST['valid'])) {
            $found = Auth::getInstance()->getCodeFromLogin($_REQUEST['login']);
            if($found) {
                ?>
        <kbd><?php echo $_SERVER['HTTP_HOST'].'/?inc=rst&amp;id='.$found['id'].'&amp;code='.$found['pwd']; ?></kbd>
        <?php } else { ?>
            <p>Utilisateur non trouvé</p>
        <?php } ?>
        <?php } ?>
    </body>
</html>
