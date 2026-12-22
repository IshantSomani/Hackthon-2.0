<?php /** Event panel on the sign-in pages. Needs $signInPoints; the photo is set in admin.css. */ ?>
<aside class="login-side">
  <p class="login-event"><img src="assets/img/su-hackathon-logo-192.webp" width="192" height="192" alt=""> <span>SU_Hackathon 2.0 <small>Sangam University, Bhilwara</small></span></p>
  <ul>
    <?php foreach ($signInPoints as [$icon, $name, $text]): ?>
      <li><?= admin_icon($icon, 20) ?> <span><strong><?= $name ?></strong> <?= $text ?></span></li>
    <?php endforeach; ?>
  </ul>
</aside>
