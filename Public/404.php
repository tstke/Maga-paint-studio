<?php
require_once __DIR__ . "/../app/bootstrap.php";
http_response_code(404);
$title = "Page not found";
require __DIR__ . "/../app/views/header.php";
?>
<h1>Page not found</h1>
<p>That page does not exist.</p><a class="btn" href="/index.php">Go home</a>
<?php require __DIR__ . "/../app/views/footer.php";
