<?php

if($uri == "/ip"){
    $outJson->ip = $cnNl->getIP();
    echo json_encode($outJson);
}

?>