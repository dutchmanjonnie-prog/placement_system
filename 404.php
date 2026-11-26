<?php require_once 'config.php';
http_response_code(404);
$title = 'Page not found'; include 'header.php'; ?>
<h1>Page not found</h1>
<p>The page you asked for does not exist. <a href="index.php">Go to the home page</a>.</p>
<?php include 'footer.php'; ?>
