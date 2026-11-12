<?php
if (class_exists('HtmlClass')) {
    $deferredNotifications = HtmlClass::flushSessionNotifications();
    if ($deferredNotifications !== '') {
        echo "<div id='deferred-notifications'>$deferredNotifications</div>";
        echo "<script>(function(){var d=document.getElementById('deferred-notifications'),t=document.getElementById('app-notifications');if(d&&t){while(d.firstChild){t.appendChild(d.firstChild);}d.remove();}})();</script>";
    }
}
?>
</div>
<script src="<?=BASE_URL.'/js/app.js'?>"></script>
</body>
</html>