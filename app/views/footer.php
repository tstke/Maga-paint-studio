</main>
<footer class="wrap">
<p><?= e($config['app_name']) ?> &copy; 2026</p>
<nav aria-label="Footer"><?php foreach (['index'=>'Home','plan'=>'Plan','mix'=>'MixColour','saved'=>'Saved Jobs','faq'=>'FAQ','privacy'=>'Privacy','terms'=>'Terms','contact'=>'Contact'] as $f => $l) echo '<a href="' . e(BASE) . "/$f.php\">$l</a>"; ?></nav>
<p>We use one essential cookie for your saved items and remember your theme. No tracking.</p>
</footer>
</body>
</html>
