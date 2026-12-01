<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');

ob_start();

function countVotes(int $cid, int $uid)
{
    global $db;
    $returns = ['votes' => 0, 'voted' => 0,];
    $q = 'select sum(v.val) as tot, case when u.id is not null then 1 else 0 end as voted '
        . ' from votes v '
        . ' left join cracks c on c.id=v.crack '
        . " left join users u on u.id=v.voter and u.id=$uid "
        . " where c.id=$cid "
        . " group by c.id";
    $ls = $db->query($q, PDO::FETCH_ASSOC);
    if (!empty($ls) && ($rw = $ls->fetch(PDO::FETCH_ASSOC))) {
        $returns['votes'] = $rw['tot'];
        $returns['voted'] = $rw['voted'];
    }
    return $returns;
}

function doVote(int $cid, int $uid, int $val)
{
    global $db;
    $q = 'insert into votes (crack, voter, val) values(:c, :u, :v)';
    $s = $db->prepare($q);
    $s->execute(['c' => $cid, 'u' => $uid, 'v' => $val,]);
}

function validInt($value, int $min = PHP_INT_MIN)
{
    if (!is_int($value) && !is_string($value)) {
        return null;
    }
    $i = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
    return false === $i ? null : $i;
}

$result = ['errors' => [],];
$status = 200;

try {
    require_once '../config.php';

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
    if ('GET' === $method) {
        $cid = validInt($_GET['cid'] ?? null, 1);
        $uid = validInt($_GET['uid'] ?? null, 0);
        if (null === $cid || null === $uid) {
            $status = 400;
            $result['errors'][] = 'Invalid parameters';
        } else {
            $v = countVotes($cid, $uid);
            $result['val'] = $v['votes'];
            $result['voted'] = $v['voted'];
        }
    } else if ('POST' === $method) {
        $decoded = json_decode(file_get_contents('php://input'));
        $cid = is_object($decoded) ? validInt($decoded->cid ?? null, 1) : null;
        $uid = is_object($decoded) ? validInt($decoded->uid ?? null, 1) : null;
        $val = is_object($decoded) ? validInt($decoded->val ?? null) : null;
        if (null === $cid || null === $uid || null === $val) {
            $status = 400;
            $result['errors'][] = 'Invalid parameters';
        } else {
            doVote($cid, $uid, $val);
            $result['ok'] = 'ok';
        }
    } else {
        $status = 405;
        header('Allow: GET, POST');
        $result['errors'][] = 'Invalid method';
    }
} catch (Throwable $e) {
    error_log('api/vote.php: ' . $e);
    $status = 500;
    $result = ['errors' => ['Internal error'],];
}

ob_end_clean();
http_response_code($status);
header('Content-Type: application/json');
echo json_encode($result);
