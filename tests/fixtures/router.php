<?php
// Tiny server for the transport tests: /slow answers too late, everything else redirects.
if (str_starts_with($_SERVER['REQUEST_URI'], '/slow')) {
    sleep(2);
    echo '{}';
    return true;
}
header('Location: http://elsewhere.test/steal', true, 302);
return true;
