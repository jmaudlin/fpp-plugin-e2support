<?php
// FPP includes this once per menu, with $plugin (this folder's name) and $menu (status, content, output or help) set.
if ($menu === 'status') {
    printf("<li><a href='plugin.php?_menu=status&plugin=%s&page=status.php'>E2 Support</a></li>\n", $plugin);
}
?>
