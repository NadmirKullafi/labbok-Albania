<?php
/** Admin sub-navigation. Include after the global header, inside admin pages. */
$here = basename($_SERVER['SCRIPT_NAME']);
$link = function (string $file, string $label) use ($here) {
    $active = $here === $file ? 'bg-ink text-paper' : 'border border-line hover:border-gold';
    echo '<a href="' . url('/admin/' . $file) . '" class="px-3 py-1.5 rounded-full text-sm ' . $active . '">' . h($label) . '</a>';
};
?>
<div class="max-w-6xl mx-auto px-5 pt-8">
  <nav class="flex flex-wrap gap-2">
    <?php
      $link('index.php', 'Dashboard');
      $link('products.php', 'Products');
      if (can_manage_catalog()) $link('categories.php', 'Categories');
      if (can_manage_catalog()) $link('locations.php', 'Locations');
      $link('orders.php', 'Orders');
      if (can_create_order()) $link('order-create.php', 'New order');
      $link('messages.php', 'Messages');
      if (in_array(user_role(), ['admin','superadmin'], true)) $link('users.php', 'Staff & users');
      if (can_manage_settings()) $link('settings.php', 'Settings');
      if (can_view_audit()) $link('audit.php', 'Audit log');
      if (can_view_audit()) $link('login-activity.php', 'Login activity');
    ?>
  </nav>
</div>
